<?php

namespace App\Console\Commands;

use App\Models\SinkronLog;
use App\Support\JadwalSinkron;
use App\Support\SinkronBerita as Penyinkron;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Dijadwalkan tiap menit (routes/console.php). Penarikan baru benar-benar jalan bila menit ini adalah titik
 * "Jarak penarikan" di jam dinding WITA (JadwalSinkron), jadi jarak bisa diubah dari admin tanpa menyentuh jadwal.
 */
#[Signature('berita:sinkron {--paksa : Tarik sekarang tanpa menunggu interval}')]
#[Description('Tarik berita terbaru dari API portal berita dan salin gambarnya')]
class SinkronBerita extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(Penyinkron $penyinkron, JadwalSinkron $jadwal): int
    {
        if (! $this->option('paksa') && ! $this->sudahWaktunya($jadwal)) {
            $this->line('Belum waktunya menarik berita.');

            return self::SUCCESS;
        }

        $log = $penyinkron->jalankan();

        if ($log === null) {
            $this->warn('Penarikan lain sedang berjalan.');

            return self::SUCCESS;
        }

        if ($log->status === SinkronLog::GAGAL) {
            $this->error("Gagal: {$log->pesan}");

            return self::FAILURE;
        }

        $this->info("Berhasil dari API {$log->sumber}: {$log->jumlah_total} berita, {$log->jumlah_baru} baru.");

        if ($log->pesan) {
            $this->warn($log->pesan);
        }

        return self::SUCCESS;
    }

    /**
     * Belum pernah menarik: tarik sekarang. Selebihnya hanya di titik jadwal, dan sekali saja per titik
     * (tombol "Tarik berita sekarang" di menit yang sama sudah dihitung).
     */
    private function sudahWaktunya(JadwalSinkron $jadwal): bool
    {
        if (! SinkronLog::query()->exists()) {
            return true;
        }

        $sekarang = now();

        return $jadwal->tepatWaktu($sekarang)
            && ! SinkronLog::query()->where('mulai_at', '>=', $sekarang->copy()->startOfMinute())->exists();
    }
}
