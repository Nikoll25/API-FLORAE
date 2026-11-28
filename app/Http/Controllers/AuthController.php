<?php

namespace App\Http\Controllers;

use App\Models\Jardin;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // Registrar un usuario y crear su jardín
    public function register(Request $request)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'acepta_terminos' => 'required|accepted',
            'version_terminos' => 'required|string|in:1.0',
        ], [
            'nombre.required' => 'Ingresa tu nombre.',
            'email.required' => 'Ingresa tu correo electrónico.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Este correo electrónico ya está registrado.',
            'password.required' => 'Ingresa una contraseña.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'acepta_terminos.required' => 'Debes aceptar los términos y condiciones.',
            'acepta_terminos.accepted' => 'Debes aceptar los términos y condiciones.',
            'version_terminos.required' => 'No se recibió la versión de los términos.',
            'version_terminos.in' => 'Debes aceptar la versión vigente de los términos.',
        ]);

        try {
            $rol = Role::where('nombre', 'usuario')->firstOrFail();

            $resultado = DB::transaction(function () use ($datos, $rol) {
                $user = User::create([
                    'nombre' => $datos['nombre'],
                    'email' => $datos['email'],
                    'password' => Hash::make($datos['password']),
                    'role_id' => $rol->id,
                    'estado' => 'activa',
                    'terminos_aceptados_en' => now(),
                    'version_terminos' => $datos['version_terminos'],
                ]);

                Jardin::create(['user_id' => $user->id]);

                return [
                    'user' => $user->load('role'),
                    'token' => $user->createToken('florae_token')->plainTextToken,
                ];
            });

            return response()->json([
                'mensaje' => 'Usuario registrado correctamente',
                'user' => $resultado['user'],
                'token' => $resultado['token'],
            ], 201);

        } catch (\Throwable $error) {
            report($error);

            return response()->json([
                'mensaje' => 'No fue posible crear la cuenta. Intenta nuevamente.',
            ], 500);
        }
    }

    // Iniciar sesión
    public function login(Request $request)
    {
        $datos = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $datos['email'])->first();

        if (!$user || !Hash::check($datos['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales son incorrectas.'],
            ]);
        }

        if ($user->estado === 'susp_voluntaria') {
            return response()->json([
                'codigo' => 'CUENTA_REACTIVABLE',
                'mensaje' => 'Tu cuenta está suspendida. ¿Deseas reactivarla?',
                'puede_reactivar' => true,
            ], 403);
        }

        if ($user->estado === 'suspendida') {
            return response()->json([
                'codigo' => 'CUENTA_SUSPENDIDA',
                'mensaje' => 'Tu cuenta fue suspendida por un administrador. No puedes reactivarla por tu cuenta.',
                'puede_reactivar' => false,
            ], 403);
        }

        if ($user->estado !== 'activa') {
            return response()->json([
                'codigo' => 'CUENTA_NO_ACTIVA',
                'mensaje' => 'Tu cuenta no está habilitada.',
            ], 403);
        }

        $token = DB::transaction(function () use ($user) {
            $cuenta = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($cuenta->estado !== 'activa') {
                return null;
            }

            return $cuenta->createToken('florae_token')->plainTextToken;
        });

        if ($token === null) {
            return response()->json([
                'mensaje' => 'La cuenta ya no está activa. Intenta iniciar sesión nuevamente.',
            ], 403);
        }

        return response()->json([
            'mensaje' => 'Inicio de sesión exitoso',
            'user' => $user->fresh()->load('role'),
            'token' => $token,
        ]);
    }

    // Reactivar una cuenta suspendida por su propietario
    public function reactivarCuenta(Request $request)
    {
        $datos = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $datos['email'])->first();

        if (!$user || !Hash::check($datos['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales son incorrectas.'],
            ]);
        }

        $token = DB::transaction(function () use ($user) {
            $cuenta = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($cuenta->estado !== 'susp_voluntaria') {
                return null;
            }

            $cuenta->update(['estado' => 'activa']);
            $cuenta->tokens()->delete();

            return $cuenta->createToken('florae_token')->plainTextToken;
        });

        if ($token === null) {
            return response()->json([
                'mensaje' => 'Esta cuenta no puede reactivarse mediante esta opción.',
            ], 403);
        }

        return response()->json([
            'mensaje' => 'Tu cuenta se reactivó correctamente.',
            'user' => $user->fresh()->load('role'),
            'token' => $token,
        ]);
    }

    // Consultar usuario autenticado
    public function me(Request $request)
    {
        return response()->json($request->user()->load('role'));
    }

    // Cerrar sesión
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'mensaje' => 'Sesión cerrada correctamente',
        ]);
    }

    // Actualizar nombre y correo
    public function actualizarPerfil(Request $request)
    {
        $user = $request->user();

        $datos = $request->validate([
            'nombre' => 'required|string|max:100',
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ]);

        $user->update($datos);

        return response()->json([
            'mensaje' => 'Información actualizada correctamente',
            'user' => $user->fresh()->load('role'),
        ]);
    }

    // Cambiar contraseña
    public function cambiarPassword(Request $request)
    {
        $datos = $request->validate([
            'password_actual' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password_actual.required' => 'Ingresa tu contraseña actual.',
            'password.required' => 'Ingresa una contraseña nueva.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas nuevas no coinciden.',
        ]);

        $user = $request->user();

        if (!Hash::check($datos['password_actual'], $user->password)) {
            throw ValidationException::withMessages([
                'password_actual' => ['La contraseña actual es incorrecta.'],
            ]);
        }

        if (Hash::check($datos['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['La nueva contraseña debe ser diferente a la actual.'],
            ]);
        }

        $user->password = Hash::make($datos['password']);
        $user->save();

        return response()->json([
            'mensaje' => 'Tu contraseña se actualizó correctamente.',
        ]);
    }

    // Suspender voluntariamente la cuenta
    public function suspenderCuenta(Request $request)
    {
        $datos = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $user = $request->user();

        if (!Hash::check($datos['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['La contraseña es incorrecta.'],
            ]);
        }

        $resultado = DB::transaction(function () use ($user) {
            $cuenta = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($cuenta->estado !== 'activa') {
                return false;
            }

            $cuenta->update(['estado' => 'susp_voluntaria']);
            $cuenta->tokens()->delete();

            return true;
        });

        if (!$resultado) {
            return response()->json([
                'mensaje' => 'La cuenta no está activa.',
            ], 409);
        }

        return response()->json([
            'mensaje' => 'Tu cuenta ha sido suspendida correctamente.',
        ]);
    }
}
