<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Cloudinary\Cloudinary;

class UserController extends Controller
{
    // Listar todos los usuarios
    public function index()
    {
        $usuarios = User::with('role')->get();

        return response()->json($usuarios);
    }

    // Consultar un usuario por su ID
    public function show($id)
    {
        $usuario = User::with('role')->findOrFail($id);

        return response()->json($usuario);
    }

    // Crear un nuevo administrador
    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $rol = Role::where('nombre', 'administrador')->firstOrFail();

        $administrador = User::create([
            'nombre' => $datos['nombre'],
            'email' => $datos['email'],
            'password' => $datos['password'],
            'role_id' => $rol->id,
            'estado' => 'activa',
            'creado_por' => $request->user()->id,
        ]);

        return response()->json([
            'mensaje' => 'Administrador creado correctamente',
            'usuario' => $administrador->load('role'),
        ], 201);
    }

    // Actualizar el perfil del usuario autenticado
    public function update(Request $request)
    {
        $usuario = $request->user();

        $datos = $request->validate([
            'nombre' => 'sometimes|required|string|max:100',
            'imagen' => 'sometimes|image|mimes:jpg,jpeg,png,webp|max:5120',
            'notificaciones_cuidados' => 'sometimes|boolean',
            'notificaciones_tratamientos' => 'sometimes|boolean',
        ]);

        if (array_key_exists('nombre', $datos)) {
            $usuario->nombre = $datos['nombre'];
        }

        if (array_key_exists('notificaciones_cuidados', $datos)) {
            $usuario->notificaciones_cuidados =
                $datos['notificaciones_cuidados'];
        }

        if (array_key_exists('notificaciones_tratamientos', $datos)) {
            $usuario->notificaciones_tratamientos =
                $datos['notificaciones_tratamientos'];
        }

        $cloudinary = null;
        $imagenAnterior = null;
        $imagenNueva = null;

        try {
            if ($request->hasFile('imagen')) {
                $cloudinary = new Cloudinary([
                    'cloud' => [
                        'cloud_name' => config('services.cloudinary.cloud_name'),
                        'api_key' => config('services.cloudinary.api_key'),
                        'api_secret' => config('services.cloudinary.api_secret'),
                    ],
                    'url' => ['secure' => true],
                ]);

                $imagenAnterior = $usuario->imagen_public_id;

                $file = $request->file('imagen');

                $resultado = $cloudinary->uploadApi()->upload(
                    $file->getRealPath(),
                    [
                        'folder' => 'florae/usuarios',
                        'resource_type' => 'image',
                    ]
                );

                $imagenNueva = $resultado['public_id'];

                $usuario->imagen_url = $resultado['secure_url'];
                $usuario->imagen_public_id = $imagenNueva;
            }

            $usuario->save();

        } catch (\Throwable $error) {
            if ($cloudinary !== null && $imagenNueva !== null) {
                try {
                    $cloudinary->uploadApi()->destroy($imagenNueva);
                } catch (\Throwable $errorCloudinary) {
                    Log::warning('No se pudo eliminar la imagen nueva', [
                        'usuario_id' => $usuario->id,
                        'error' => $errorCloudinary->getMessage(),
                    ]);
                }
            }

            Log::error('Error al actualizar el perfil', [
                'usuario_id' => $usuario->id,
                'error' => $error->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudo actualizar el perfil.',
            ], 500);
        }

        if ($cloudinary !== null && !empty($imagenAnterior)) {
            try {
                $cloudinary->uploadApi()->destroy($imagenAnterior);
            } catch (\Throwable $error) {
                Log::warning('No se pudo eliminar la imagen anterior', [
                    'usuario_id' => $usuario->id,
                    'error' => $error->getMessage(),
                ]);
            }
        }

        return response()->json([
            'mensaje' => 'Perfil actualizado correctamente',
            'usuario' => $usuario->load('role'),
        ], 200);
    }

    // Suspender una cuenta desde el panel administrativo
    public function suspend(Request $request, $id)
    {
        if ((int) $id === (int) $request->user()->id) {
            return response()->json([
                'mensaje' => 'Para suspender tu propia cuenta utiliza la opción de Mi Perfil.',
            ], 403);
        }

        try {
            $resultado = DB::transaction(function () use ($id) {
                $usuario = User::whereKey($id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($usuario->estado === 'suspendida') {
                    return [
                        'estado' => 'ya_suspendida',
                        'usuario' => $usuario,
                    ];
                }

                $usuario->update([
                    'estado' => 'suspendida',
                ]);

                $usuario->tokens()->delete();

                return [
                    'estado' => 'suspendida',
                    'usuario' => $usuario,
                ];
            });

            if ($resultado['estado'] === 'ya_suspendida') {
                return response()->json([
                    'mensaje' => 'Esta cuenta ya está suspendida por un administrador.',
                ], 409);
            }

            return response()->json([
                'mensaje' => 'Cuenta suspendida correctamente por un administrador.',
                'usuario' => $resultado['usuario']->load('role'),
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $error) {
            return response()->json([
                'mensaje' => 'El usuario no existe.',
            ], 404);

        } catch (\Throwable $error) {
            Log::error('Error al suspender la cuenta', [
                'usuario_id' => $id,
                'error' => $error->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudo suspender la cuenta.',
            ], 500);
        }
    }

    // Reactivar una cuenta desde el panel administrativo
    public function activate($id)
    {
        try {
            $resultado = DB::transaction(function () use ($id) {
                $usuario = User::whereKey($id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!in_array(
                    $usuario->estado,
                    ['suspendida', 'susp_voluntaria'],
                    true
                )) {
                    return null;
                }

                $usuario->update([
                    'estado' => 'activa',
                ]);

                return $usuario;
            });

            if ($resultado === null) {
                return response()->json([
                    'mensaje' => 'Esta cuenta no está suspendida.',
                ], 409);
            }

            return response()->json([
                'mensaje' => 'Cuenta reactivada correctamente por un administrador.',
                'usuario' => $resultado->load('role'),
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $error) {
            return response()->json([
                'mensaje' => 'El usuario no existe.',
            ], 404);

        } catch (\Throwable $error) {
            Log::error('Error al reactivar la cuenta', [
                'usuario_id' => $id,
                'error' => $error->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudo reactivar la cuenta.',
            ], 500);
        }
    }

    // Eliminar definitivamente la cuenta del usuario autenticado
    public function destroy(Request $request)
    {
        $datos = $request->validate([
            'password' => 'required|string',
        ]);

        $usuario = $request->user();

        if (!Hash::check($datos['password'], $usuario->password)) {
            return response()->json([
                'mensaje' => 'La contraseña es incorrecta.',
                'errors' => [
                    'password' => ['La contraseña es incorrecta.'],
                ],
            ], 422);
        }

        $usuarioId = $usuario->id;
        $imagenPublicId = $usuario->imagen_public_id;

        try {
            $resultado = DB::transaction(function () use ($usuarioId) {
                $usuario = User::with('role')
                    ->whereKey($usuarioId)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Evitamos eliminar al último administrador activo
                if ($usuario->esAdministrador() && $usuario->estado === 'activa') {
                    $administradoresActivos = User::whereHas('role', function ($query) {
                        $query->where('nombre', 'administrador');
                    })
                    ->where('estado', 'activa')
                    ->count();

                    if ($administradoresActivos <= 1) {
                        return [
                            'eliminado' => false,
                            'mensaje' => 'No puedes eliminar tu cuenta porque eres el único administrador activo.',
                        ];
                    }
                }

                // Los registros relacionados deben tener sus claves foráneas configuradas
                $usuario->delete();

                return [
                    'eliminado' => true,
                ];
            });

            if (!$resultado['eliminado']) {
                return response()->json([
                    'mensaje' => $resultado['mensaje'],
                ], 403);
            }

        } catch (\Illuminate\Database\QueryException $error) {
            Log::error('Error de base de datos al eliminar la cuenta', [
                'usuario_id' => $usuarioId,
                'error' => $error->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudo eliminar la cuenta porque existen registros relacionados que impiden la operación.',
            ], 409);

        } catch (\Throwable $error) {
            Log::error('Error al eliminar la cuenta', [
                'usuario_id' => $usuarioId,
                'error' => $error->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'Ocurrió un error al eliminar la cuenta. Inténtalo nuevamente.',
            ], 500);
        }

        // Eliminamos la fotografía después de confirmar la eliminación en la base de datos
        if (!empty($imagenPublicId)) {
            try {
                $cloudinary = new Cloudinary([
                    'cloud' => [
                        'cloud_name' => config('services.cloudinary.cloud_name'),
                        'api_key' => config('services.cloudinary.api_key'),
                        'api_secret' => config('services.cloudinary.api_secret'),
                    ],
                    'url' => ['secure' => true],
                ]);

                $cloudinary->uploadApi()->destroy($imagenPublicId);

            } catch (\Throwable $error) {
                Log::warning('No se pudo eliminar la fotografía del usuario', [
                    'usuario_id' => $usuarioId,
                    'imagen_public_id' => $imagenPublicId,
                    'error' => $error->getMessage(),
                ]);
            }
        }

        return response()->json([
            'mensaje' => 'Cuenta eliminada correctamente.',
        ], 200);
    }
}
