<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Membuat akun panel admin, atau mengganti kata sandinya bila username sudah ada.
 *
 * Tanpa --sandi, kata sandi dibuat acak (16 huruf dan angka, pola yang sama dengan kdi-bkpsdm) dan hanya
 * ditampilkan sekali di terminal. Kata sandi yang ditulis di berkas atau riwayat repositori terbaca siapa pun.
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
        $sandi = $sandiSendiri !== null ? (string) $sandiSendiri : Str::password(self::PANJANG_SANDI, symbols: false);

        $validasi = Validator::make(
            ['username' => $username, 'sandi' => $sandi],
            ['username' => ['required', 'alpha_dash', 'max:50'], 'sandi' => ['required', 'string', 'min:8']],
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
            $this->warn("Akun admin {$aksi}. Nama pengguna: {$username}, kata sandi: {$sandi}");
            $this->line('Catat kata sandi ini sekarang; kata sandi tidak ditampilkan lagi.');
        } else {
            $this->info("Akun admin {$aksi}. Nama pengguna: {$username}.");
        }

        return self::SUCCESS;
    }
}
