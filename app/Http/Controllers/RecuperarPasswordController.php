<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;

class RecuperarPasswordController extends Controller
{
    // Enviar el enlace de recuperación
    public function solicitarEnlace(Request $request)
    {
        $datos = $request->validate([
            'email' => 'required|email|max:150',
            'plataforma' => 'sometimes|string|in:web,movil',
        ], [
            'email.required' => 'Ingresa tu correo electrónico.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'plataforma.in' => 'La plataforma no es válida.',
        ]);

        try {
            Password::sendResetLink([
                'email' => $datos['email'],
            ]);

            return response()->json([
                'mensaje' => 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña.',
            ], 200);

        } catch (\Throwable $error) {
            report($error);

            return response()->json([
                'mensaje' => 'No fue posible procesar la solicitud. Intenta nuevamente.',
            ], 500);
        }
    }

    // Restablecer la contraseña
    public function restablecerPassword(Request $request)
    {
        $datos = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email|max:150',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'token.required' => 'El enlace de recuperación no es válido.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El correo electrónico no es válido.',
            'password.required' => 'Ingresa una nueva contraseña.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        try {
            $estado = DB::transaction(function () use ($datos) {
                return Password::reset(
                    $datos,
                    function (User $user, string $password) {
                        $user->forceFill([
                            'password' => Hash::make($password),
                            'remember_token' => Str::random(60),
                        ])->save();

                        // Cerrar las sesiones anteriores
                        $user->tokens()->delete();

                        event(new PasswordReset($user));
                    }
                );
            });

            if ($estado !== Password::PASSWORD_RESET) {
                return response()->json([
                    'mensaje' => 'El enlace de recuperación no es válido o ha expirado.',
                ], 422);
            }

            return response()->json([
                'mensaje' => 'Tu contraseña se actualizó correctamente.',
            ], 200);

        } catch (\Throwable $error) {
            report($error);

            return response()->json([
                'mensaje' => 'No fue posible restablecer la contraseña.',
            ], 500);
        }
    }
}
