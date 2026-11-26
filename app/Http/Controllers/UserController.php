<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Models\Plan;
use App\Models\Suscripcion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Cloudinary\Cloudinary;
use Throwable;

class UserController extends Controller
{
    private const CAMPOS = [
        'id', 'role_id', 'nombre', 'email', 'imagen_url',
        'estado', 'fecha_registro', 'email_verificado_en',
    ];

    // Listar todos los usuarios
    public function index()
    {
        try {
            $usuarios = User::select(self::CAMPOS)
                ->with('role:id,nombre')
                ->orderByDesc('fecha_registro')
                ->get();

            return response()->json($usuarios);
        } catch (Throwable $error) {
            Log::error('Error al consultar usuarios', ['error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudieron consultar los usuarios.'], 500);
        }
    }

    // Consultar el detalle de un usuario
    public function show($id)
    {
        try {
            $usuario = User::select(self::CAMPOS)
                ->with('role:id,nombre')
                ->findOrFail($id);

            $suscripcion = Suscripcion::with('plan')
                ->where('usuario_id', $id)
                ->where('estado', 'activa')
                ->whereDate('fecha_inicio', '<=', today())
                ->whereDate('fecha_vencimiento', '>', today())
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('id')
                ->first();

            $plan = $suscripcion?->plan ?? Plan::where('nombre', 'Gratuito')
                ->where('estado', 'activo')
                ->first();

            $usuario->setAttribute('plan_actual', $plan?->nombre);
            $usuario->setAttribute('fecha_vencimiento_plan', $suscripcion?->fecha_vencimiento);

            return response()->json($usuario);
        } catch (ModelNotFoundException $error) {
            return response()->json(['mensaje' => 'El usuario no existe.'], 404);
        } catch (Throwable $error) {
            Log::error('Error al consultar usuario', ['usuario_id' => $id, 'error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudo consultar el usuario.'], 500);
        }
    }

    // Crear un nuevo administrador
    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        try {
            $rol = Role::where('nombre', 'administrador')->first();

            if (!$rol) {
                return response()->json(['mensaje' => 'El rol de administrador no está disponible.'], 503);
            }

            $administrador = User::create([
                'nombre' => $datos['nombre'],
                'email' => $datos['email'],
                'password' => $datos['password'],
                'role_id' => $rol->id,
                'estado' => 'activa',
                'creado_por' => $request->user()->id,
            ]);

            return response()->json([
                'mensaje' => 'Administrador creado correctamente.',
                'usuario' => $administrador->load('role'),
            ], 201);
        } catch (Throwable $error) {
            Log::error('Error al crear administrador', ['error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudo crear el administrador.'], 500);
        }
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

        $usuario->fill(collect($datos)->except('imagen')->all());

        $cloudinary = null;
        $imagenAnterior = null;
        $imagenNueva = null;

        try {
            if ($request->hasFile('imagen')) {
                $cloudinary = $this->cloudinary();
                $imagenAnterior = $usuario->imagen_public_id;

                $resultado = $cloudinary->uploadApi()->upload(
                    $request->file('imagen')->getRealPath(),
                    ['folder' => 'florae/usuarios', 'resource_type' => 'image']
                );

                $imagenNueva = $resultado['public_id'];
                $usuario->imagen_url = $resultado['secure_url'];
                $usuario->imagen_public_id = $imagenNueva;
            }

            $usuario->save();
        } catch (Throwable $error) {
            if ($cloudinary && $imagenNueva) {
                $this->eliminarImagen($cloudinary, $imagenNueva);
            }

            Log::error('Error al actualizar perfil', ['usuario_id' => $usuario->id, 'error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudo actualizar el perfil.'], 500);
        }

        if ($cloudinary && $imagenAnterior) {
            $this->eliminarImagen($cloudinary, $imagenAnterior);
        }

        return response()->json([
            'mensaje' => 'Perfil actualizado correctamente.',
            'usuario' => $usuario->load('role'),
        ]);
    }

    // Suspender una cuenta desde el panel administrativo
    public function suspend(Request $request, $id)
    {
        if ((int) $id === (int) $request->user()->id) {
            return response()->json(['mensaje' => 'No puedes suspender tu propia cuenta desde el panel administrativo.'], 403);
        }

        try {
            return DB::transaction(function () use ($request, $id) {
                // Bloquear las cuentas en el mismo orden
                $usuarios = User::whereIn('id', [$request->user()->id, $id])
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $administrador = $usuarios->get($request->user()->id);
                $usuario = $usuarios->get($id);

                if (!$administrador || !$administrador->estaActivo() || !$administrador->esAdministrador()) {
                    return response()->json(['mensaje' => 'No tienes permisos para suspender esta cuenta.'], 403);
                }

                if (!$usuario) {
                    return response()->json(['mensaje' => 'El usuario no existe.'], 404);
                }

                if ($usuario->suspensionAdministrativa()) {
                    return response()->json(['mensaje' => 'Esta cuenta ya está suspendida.'], 409);
                }

                if ($usuario->suspensionVoluntaria()) {
                    return response()->json(['mensaje' => 'No puedes modificar una suspensión voluntaria.'], 409);
                }

                if (!$usuario->estaActivo()) {
                    return response()->json(['mensaje' => 'La cuenta no se encuentra activa.'], 409);
                }

                $usuario->update(['estado' => 'suspendida']);
                $usuario->tokens()->delete();

                return response()->json([
                    'mensaje' => 'Cuenta suspendida correctamente.',
                    'usuario' => User::select(self::CAMPOS)->with('role:id,nombre')->findOrFail($id),
                ]);
            });
        } catch (Throwable $error) {
            Log::error('Error al suspender usuario', ['usuario_id' => $id, 'error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudo suspender la cuenta.'], 500);
        }
    }

    // Reactivar una cuenta suspendida administrativamente
    public function activate(Request $request, $id)
    {
        try {
            return DB::transaction(function () use ($request, $id) {
                $usuarios = User::whereIn('id', [$request->user()->id, $id])
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $administrador = $usuarios->get($request->user()->id);
                $usuario = $usuarios->get($id);

                if (!$administrador || !$administrador->estaActivo() || !$administrador->esAdministrador()) {
                    return response()->json(['mensaje' => 'No tienes permisos para reactivar esta cuenta.'], 403);
                }

                if (!$usuario) {
                    return response()->json(['mensaje' => 'El usuario no existe.'], 404);
                }

                if ($usuario->suspensionVoluntaria()) {
                    return response()->json(['mensaje' => 'Solo el propietario puede reactivar una cuenta suspendida voluntariamente.'], 403);
                }

                if (!$usuario->suspensionAdministrativa()) {
                    return response()->json(['mensaje' => 'Esta cuenta no está suspendida administrativamente.'], 409);
                }

                $usuario->update(['estado' => 'activa']);

                return response()->json([
                    'mensaje' => 'Cuenta reactivada correctamente.',
                    'usuario' => User::select(self::CAMPOS)->with('role:id,nombre')->findOrFail($id),
                ]);
            });
        } catch (Throwable $error) {
            Log::error('Error al reactivar usuario', ['usuario_id' => $id, 'error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudo reactivar la cuenta.'], 500);
        }
    }

    // Eliminar la cuenta del usuario autenticado
    public function destroy(Request $request)
    {
        $datos = $request->validate(['password' => 'required|string']);
        $usuario = $request->user();

        if (!Hash::check($datos['password'], $usuario->password)) {
            return response()->json([
                'mensaje' => 'La contraseña es incorrecta.',
                'errors' => ['password' => ['La contraseña es incorrecta.']],
            ], 422);
        }

        $usuarioId = $usuario->id;
        $imagenPublicId = $usuario->imagen_public_id;

        try {
            $eliminado = DB::transaction(function () use ($usuarioId) {
                $usuario = User::with('role')->whereKey($usuarioId)->lockForUpdate()->firstOrFail();

                // Evitar eliminar al último administrador activo
                if ($usuario->esAdministrador() && $usuario->estaActivo()) {
                    $administradoresActivos = User::whereHas('role', function ($query) {
                        $query->where('nombre', 'administrador');
                    })->where('estado', 'activa')->count();

                    if ($administradoresActivos <= 1) {
                        return false;
                    }
                }

                $usuario->tokens()->delete();
                $usuario->delete();

                return true;
            });

            if (!$eliminado) {
                return response()->json(['mensaje' => 'No puedes eliminar tu cuenta porque eres el único administrador activo.'], 403);
            }
        } catch (QueryException $error) {
            Log::error('Error de base de datos al eliminar cuenta', ['usuario_id' => $usuarioId, 'error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudo eliminar la cuenta debido a sus registros relacionados.'], 409);
        } catch (Throwable $error) {
            Log::error('Error al eliminar cuenta', ['usuario_id' => $usuarioId, 'error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudo eliminar la cuenta.'], 500);
        }

        if ($imagenPublicId) {
            try {
                $this->eliminarImagen($this->cloudinary(), $imagenPublicId);
            } catch (Throwable $error) {
                Log::warning('No se pudo eliminar la fotografía', ['usuario_id' => $usuarioId, 'error' => $error->getMessage()]);
            }
        }

        return response()->json(['mensaje' => 'Cuenta eliminada correctamente.']);
    }

    // Configuración de Cloudinary
    private function cloudinary()
    {
        return new Cloudinary([
            'cloud' => [
                'cloud_name' => config('services.cloudinary.cloud_name'),
                'api_key' => config('services.cloudinary.api_key'),
                'api_secret' => config('services.cloudinary.api_secret'),
            ],
            'url' => ['secure' => true],
        ]);
    }

    // Eliminar una imagen de Cloudinary
    private function eliminarImagen($cloudinary, $publicId)
    {
        try {
            $cloudinary->uploadApi()->destroy($publicId);
        } catch (Throwable $error) {
            Log::warning('No se pudo eliminar la imagen', ['public_id' => $publicId, 'error' => $error->getMessage()]);
        }
    }
}
