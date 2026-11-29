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
        \Illuminate\Auth\Notifications\ResetPassword::createUrlUsing(
            fn ($user, string $token) => rtrim(config('app.url'), '/')
                .'/reset-password?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset())
        );
    }
}
