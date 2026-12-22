<?php

namespace App\Livewire\Admin;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Mengganti kata sandi akun admin yang sedang masuk. Kata sandi baru harus memenuhi Password::defaults()
 * (AppServiceProvider); daftar syarat di formulir memeriksa hal yang sama di peramban.
 *
 * Setelah diganti, sesi di perangkat lain keluar (middleware auth.session di bootstrap/app.php); perangkat ini
 * tetap masuk.
 */
#[Layout('layouts::admin')]
#[Title('Kata sandi')]
class GantiSandi extends Component
{
    public string $sandiLama = '';

    public string $sandiBaru = '';

    public string $ulangiSandi = '';

    #[Locked]
    public bool $berhasil = false;

    public function simpan(): void
    {
        $this->berhasil = false;

        $this->validate(
            [
                'sandiLama' => ['required', 'string', 'current_password:web'],
                'sandiBaru' => [
                    'required',
                    'string',
                    Password::defaults(),
                    'different:sandiLama',
                ],
                'ulangiSandi' => ['required', 'same:sandiBaru'],
            ],
            [
                'sandiLama.required' => 'Kata sandi sekarang wajib diisi.',
                'sandiLama.current_password' => 'Kata sandi sekarang salah.',
                'sandiBaru.required' => 'Kata sandi baru wajib diisi.',
                'sandiBaru.min' => 'Kata sandi baru paling sedikit 8 karakter.',
                'sandiBaru.max' => 'Kata sandi baru paling panjang 255 karakter.',
                'sandiBaru.password.mixed' => 'Kata sandi baru harus memuat huruf kapital dan huruf kecil.',
                'sandiBaru.password.symbols' => 'Kata sandi baru harus memuat paling sedikit satu simbol.',
                'sandiBaru.different' => 'Kata sandi baru harus berbeda dari yang sekarang.',
                'ulangiSandi.required' => 'Ketik ulang kata sandi baru.',
                'ulangiSandi.same' => 'Ketikan ulang tidak sama dengan kata sandi baru.',
            ],
        );

        Auth::user()->update(['password' => $this->sandiBaru]);

        // Memperbarui cookie "ingat saya" perangkat ini dengan sidik kata sandi baru supaya tidak ikut keluar.
        Auth::logoutOtherDevices($this->sandiBaru);

        $this->reset('sandiLama', 'sandiBaru', 'ulangiSandi');
        $this->berhasil = true;
    }

    public function render(): View
    {
        return view('livewire.admin.ganti-sandi');
    }
}
