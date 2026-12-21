<?php

namespace App\Livewire\Admin;

use App\Models\Berita;
use App\Models\SinkronLog;
use App\Support\JadwalSinkron;
use App\Support\MuatUlangLayar;
use App\Support\Pengaturan;
use App\Support\SinkronBerita;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Beranda admin: keadaan penarikan berita, tombol tarik sekarang, tombol muat ulang layar, riwayat penarikan,
 * dan pratinjau layar.
 */
#[Layout('layouts::admin')]
#[Title('Beranda')]
class Beranda extends Component
{
    /** Hasil tombol "Tarik berita sekarang": [berhasil, pesan]. */
    #[Locked]
    public ?array $hasilTarik = null;

    /** Pesan setelah tombol "Muat ulang layar" ditekan. */
    #[Locked]
    public ?string $hasilMuatUlang = null;

    public function tarikSekarang(SinkronBerita $sinkron): void
    {
        $log = $sinkron->jalankan();

        $this->hasilTarik = match (true) {
            $log === null => [false, 'Penarikan lain sedang berjalan. Tunggu sebentar lalu muat ulang halaman ini.'],
            $log->status === SinkronLog::BERHASIL => [true, "Berhasil: {$log->jumlah_total} berita dari API {$log->sumber}, {$log->jumlah_baru} baru. Layar memperbarui diri dalam 30 detik."],
            default => [false, 'Gagal menarik berita. '.$log->pesan],
        };
    }

    /**
     * Cadangan bila layar perlu disegarkan: semua layar yang terbuka memuat ulang halaman pada pemeriksaan
     * berikutnya (paling lama 30 detik).
     */
    public function muatUlangLayar(MuatUlangLayar $muatUlang): void
    {
        $muatUlang->minta();

        $this->hasilMuatUlang = 'Perintah terkirim pukul '.now()->timezone(JadwalSinkron::ZONA)->format('H.i')
            .' WITA. Semua layar yang terbuka, termasuk pratinjau di bawah, memuat ulang dalam 30 detik.';
    }

    public function render(Pengaturan $pengaturan, JadwalSinkron $jadwal, MuatUlangLayar $muatUlang): View
    {
        $terakhir = SinkronLog::query()->latest('mulai_at')->latest('id')->first();

        return view('livewire.admin.beranda', [
            'jumlahTayang' => Berita::query()->tayang()->limit($pengaturan->ambil('jumlah_berita'))->get(['id'])->count(),
            'jumlahBerita' => (int) $pengaturan->ambil('jumlah_berita'),
            'jumlahTersimpan' => Berita::query()->count(),
            'jumlahDisembunyikan' => Berita::query()->where('tampil', false)->count(),
            'terakhir' => $terakhir,
            'terakhirBerhasil' => SinkronLog::terakhirBerhasil(),
            'berikutnya' => $jadwal->berikutnya(now()),
            'interval' => Pengaturan::PILIHAN_INTERVAL[$jadwal->menit()],
            'muatUlangTerakhir' => $muatUlang->terakhir()?->timezone(JadwalSinkron::ZONA),
            'riwayat' => SinkronLog::query()->latest('mulai_at')->latest('id')->limit(10)->get(),
        ]);
    }
}
