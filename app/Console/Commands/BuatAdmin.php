<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Console\Formatter\OutputFormatter;

/**
 * Membuat akun panel admin, atau mengganti kata sandinya bila username sudah ada.
 *
 * Kata sandi harus memenuhi Password::defaults() (AppServiceProvider): paling sedikit 8 karakter dengan huruf
 * kapital, huruf kecil, dan simbol. Tanpa --sandi, kata sandi dibuat acak (16 karakter: huruf, angka, simbol) dan
 * hanya ditampilkan sekali di terminal. Kata sandi yang ditulis di berkas atau riwayat repositori terbaca siapa pun.
 */
#[Signature('admin:buat {username=admin : Nama pengguna untuk masuk} {--nama= : Nama tampilan} {--sandi= : Kata sandi sendiri (tanpa opsi ini dibuat acak)}')]
#[Description('Buat akun admin atau ganti kata sandinya')]
class BuatAdmin extends Command
{
    public const PANJANG_SANDI = 16;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $username = Str::lower(trim((string) $this->argument('username')));
        $sandiSendiri = $this->option('sandi');
        $sandi = $sandiSendiri !== null ? (string) $sandiSendiri : $this->sandiAcak();

        $validasi = Validator::make(
            ['username' => $username, 'sandi' => $sandi],
            [
                'username' => ['required', 'alpha_dash', 'max:50'],
                'sandi' => ['required', 'string', Password::defaults()],
            ],
            [
                'sandi.required' => 'Kata sandi wajib diisi.',
                'sandi.min' => 'Kata sandi paling sedikit :min karakter.',
                'sandi.max' => 'Kata sandi paling panjang :max karakter.',
                'sandi.password.mixed' => 'Kata sandi harus memuat huruf kapital dan huruf kecil.',
                'sandi.password.symbols' => 'Kata sandi harus memuat paling sedikit satu simbol.',
            ],
        );

        if ($validasi->fails()) {
            foreach ($validasi->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        $pengguna = User::query()->firstOrNew(['username' => $username]);
        $baru = ! $pengguna->exists;

        $pengguna->fill([
            'name' => $this->option('nama') ?: ($pengguna->name ?? 'Administrator'),
            'password' => $sandi,
        ]);

        // Sesi "ingat saya" di perangkat lain tidak berlaku lagi setelah kata sandi diganti.
        $pengguna->setRememberToken(Str::random(60));
        $pengguna->save();

        $aksi = $baru ? 'dibuat' : 'diperbarui';

        if ($sandiSendiri === null) {
            // Simbol seperti < > dan \ diartikan sebagai format konsol bila tidak di-escape.
            $this->warn(OutputFormatter::escape("Akun admin {$aksi}. Nama pengguna: {$username}, kata sandi: {$sandi}"));
            $this->line('Catat kata sandi ini sekarang; kata sandi tidak ditampilkan lagi.');
        } else {
            $this->info("Akun admin {$aksi}. Nama pengguna: {$username}.");
        }

        return self::SUCCESS;
    }

    /**
     * Kata sandi acak yang lolos Password::defaults(). Str::password hanya menjamin ada satu huruf, belum tentu
     * kapital dan huruf kecil sekaligus, jadi dibuat ulang sampai lolos.
     */
    private function sandiAcak(): string
    {
        do {
            $sandi = Str::password(self::PANJANG_SANDI);
        } while (Validator::make(['sandi' => $sandi], ['sandi' => Password::defaults()])->fails());

        return $sandi;
    }
}
