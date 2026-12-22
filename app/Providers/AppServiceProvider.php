<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        // Syarat kata sandi akun admin, dipakai form "Kata sandi" dan `admin:buat`. Daftar syarat di
        // resources/views/livewire/admin/ganti-sandi.blade.php memeriksa hal yang sama di peramban.
        Password::defaults(fn (): Password => Password::min(8)->max(255)->mixedCase()->symbols());
    }
}
