<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // El enlace del correo apunta a la pantalla de restablecimiento del frontend Vue.
        // Usa el origen desde el que se hizo la petición (localhost o túnel de Cloudflare)
        // para que funcione en ambos sitios sin tocar APP_URL.
        \Illuminate\Auth\Notifications\ResetPassword::createUrlUsing(function ($user, string $token) {
            $base = rtrim(config('app.url'), '/');

            // Solo se acepta un origen conocido: así nadie puede falsear la cabecera Host
            // y hacer que el correo apunte a un dominio ajeno.
            $host = request()->getHost();
            $allowed = in_array($host, ['localhost', '127.0.0.1'], true)
                || str_ends_with($host, '.trycloudflare.com');

            if ($allowed) {
                $base = request()->getSchemeAndHttpHost();
            }

            return $base.'/reset-password?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset());
        });
    }
}
