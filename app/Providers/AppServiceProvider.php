<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Generar el enlace según la plataforma
        ResetPassword::createUrlUsing(function ($user, string $token) {
            $plataforma = request()->input('plataforma', 'web');

            if ($plataforma === 'movil') {
                $frontend = rtrim(config('app.mobile_frontend_url'), '/');
                $ruta = '/restablecerPassword';
            } else {
                $frontend = rtrim(config('app.frontend_url'), '/');
                $ruta = '/restablecer-password';
            }

            return $frontend . $ruta . '?' . http_build_query([
                'token' => $token,
                'email' => $user->email,
            ]);
        });
    }
}
