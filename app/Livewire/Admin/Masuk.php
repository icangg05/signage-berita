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
    /**
     * Salah sebanyak ini (dalam JENDELA_DETIK) mengunci formulir selama KUNCI_DETIK penuh, dihitung dari
     * percobaan salah terakhir. Hitungan per nama pengguna dan alamat IP.
     */
    public const MAKS_PERCOBAAN = 3;

    public const KUNCI_DETIK = 60;

    public const JENDELA_DETIK = 15 * 60;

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

        if ($this->sisaKunci() > 0) {
            event(new Lockout(request()));

            throw ValidationException::withMessages([
                'username' => 'Terlalu banyak percobaan salah. Coba lagi dalam '.$this->sisaKunci().' detik.',
            ]);
        }

        $kunci = $this->kunciPembatas();
        $kredensial = ['username' => Str::lower(trim($this->username)), 'password' => $this->password];

        if (! Auth::attempt($kredensial, $this->ingat)) {
            RateLimiter::hit($kunci, self::JENDELA_DETIK);
            $this->password = '';
            $sisaPercobaan = self::MAKS_PERCOBAAN - RateLimiter::attempts($kunci);

            if ($sisaPercobaan <= 0) {
                RateLimiter::clear($kunci);
                RateLimiter::hit($this->kunciTerkunci(), self::KUNCI_DETIK);
                event(new Lockout(request()));

                throw ValidationException::withMessages([
                    'username' => 'Terlalu banyak percobaan salah. Coba lagi dalam '.self::KUNCI_DETIK.' detik.',
                ]);
            }

            throw ValidationException::withMessages([
                'username' => "Nama pengguna atau kata sandi salah. Sisa {$sisaPercobaan} percobaan sebelum dikunci ".self::KUNCI_DETIK.' detik.',
            ]);
        }

        RateLimiter::clear($kunci);
        session()->regenerate();

        $this->redirectIntended(route('admin.beranda'));
    }

    public function render(): View
    {
        return view('livewire.admin.masuk', ['sisaKunci' => $this->sisaKunci()]);
    }

    /**
     * Detik sampai formulir boleh dicoba lagi untuk nama pengguna ini; 0 bila tidak dikunci.
     */
    private function sisaKunci(): int
    {
        $kunci = $this->kunciTerkunci();

        return RateLimiter::tooManyAttempts($kunci, 1) ? max(1, RateLimiter::availableIn($kunci)) : 0;
    }

    private function kunciPembatas(): string
    {
        return 'admin-masuk:'.$this->identitas();
    }

    private function kunciTerkunci(): string
    {
        return 'admin-masuk-terkunci:'.$this->identitas();
    }

    private function identitas(): string
    {
        return Str::transliterate(Str::lower(trim($this->username)).'|'.request()->ip());
    }
}
