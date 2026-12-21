<?php

namespace App\Livewire\Admin;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Masuk ke panel admin layar dengan nama pengguna dan kata sandi. Akun dibuat dari terminal: `php artisan admin:buat`.
 */
#[Layout('layouts::admin-tamu')]
#[Title('Masuk')]
class Masuk extends Component
{
    /** Salah kata sandi sebanyak ini mengunci formulir selama KUNCI_DETIK. */
    public const MAKS_PERCOBAAN = 5;

    public const KUNCI_DETIK = 60;

    public string $username = '';

    public string $password = '';

    public bool $ingat = false;

    public function masuk(): void
    {
        $this->validate(
            [
                'username' => ['required', 'string', 'max:50'],
                'password' => ['required', 'string', 'max:255'],
            ],
            [
                'username.required' => 'Nama pengguna wajib diisi.',
                'password.required' => 'Kata sandi wajib diisi.',
            ],
        );

        $kunci = $this->kunciPembatas();

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN)) {
            event(new Lockout(request()));

            throw ValidationException::withMessages([
                'username' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.',
            ]);
        }

        $kredensial = ['username' => Str::lower(trim($this->username)), 'password' => $this->password];

        if (! Auth::attempt($kredensial, $this->ingat)) {
            RateLimiter::hit($kunci, self::KUNCI_DETIK);
            $this->password = '';

            throw ValidationException::withMessages([
                'username' => 'Nama pengguna atau kata sandi salah.',
            ]);
        }

        RateLimiter::clear($kunci);
        session()->regenerate();

        $this->redirectIntended(route('admin.beranda'));
    }

    public function render(): View
    {
        return view('livewire.admin.masuk');
    }

    private function kunciPembatas(): string
    {
        return 'admin-masuk:'.Str::transliterate(Str::lower(trim($this->username)).'|'.request()->ip());
    }
}
