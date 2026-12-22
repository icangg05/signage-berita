<?php

namespace App\Livewire\Admin;

use App\Models\Berita;
use App\Models\SinkronLog;
use App\Support\JadwalSinkron;
use App\Support\MuatUlangLayar;
use App\Support\Pengaturan;
use App\Support\SinkronBerita;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Beranda admin: keadaan penarikan berita, tombol tarik sekarang, tombol muat ulang layar, riwayat penarikan,
 * dan pratinjau layar. Kartu koneksi video wall adalah komponen sendiri (StatusVideoWall) yang di-poll lebih sering.
 */
#[Layout('layouts::admin')]
#[Title('Beranda')]
class Beranda extends Component
{
    /** Jeda antarpenarikan dari tombol "Tarik berita sekarang", berlaku untuk semua admin. */
    public const JEDA_TARIK_DETIK = 60;

    private const KUNCI_JEDA_TARIK = 'admin:tarik-berita-terakhir';

    /** Hasil tombol "Tarik berita sekarang": [berhasil, pesan]. */
    #[Locked]
    public ?array $hasilTarik = null;

    /** Hasil tombol "Muat ulang layar": [berhasil, pesan]. */
    #[Locked]
    public ?array $hasilMuatUlang = null;

    public function tarikSekarang(SinkronBerita $sinkron): void
    {
        // Cache::add atomik: dua klik bersamaan dari dua tab tetap hanya satu yang lolos.
        if (! Cache::add(self::KUNCI_JEDA_TARIK, now()->getTimestamp(), self::JEDA_TARIK_DETIK)) {
            $this->hasilTarik = [false, 'Berita baru saja ditarik. Tunggu '.$this->sisaJedaTarik().' detik lagi sebelum menarik lagi.'];

            return;
        }

        $log = $sinkron->jalankan();

        $this->hasilTarik = match (true) {
            $log === null => [false, 'Penarikan lain sedang berjalan. Tunggu sebentar lalu muat ulang halaman ini.'],
            $log->status === SinkronLog::BERHASIL => [true, "Berhasil: {$log->jumlah_total} berita dari API {$log->sumber}, {$log->jumlah_baru} baru. Layar memperbarui diri dalam 30 detik."],
            default => [false, 'Gagal menarik berita. '.$log->pesan],
        };
    }

    /**
     * Cadangan bila layar perlu disegarkan: semua layar yang terbuka memuat ulang halaman pada pemeriksaan
     * berikutnya (paling lama 5 detik). Ditolak bila perintah sebelumnya belum lewat jedanya.
     */
    public function muatUlangLayar(MuatUlangLayar $muatUlang): void
    {
        if ($muatUlang->minta() === null) {
            $this->hasilMuatUlang = [false, 'Layar baru saja diminta memuat ulang. Tunggu '.$muatUlang->sisaJeda().' detik lagi sebelum meminta lagi.'];

            return;
        }

        $this->hasilMuatUlang = [true, 'Perintah terkirim pukul '.now()->timezone(JadwalSinkron::ZONA)->format('H.i.s')
            .' WITA. Semua layar yang terbuka, termasuk pratinjau di bawah, memuat ulang dalam 5 detik.'];
    }

    /**
     * Detik sampai tombol "Tarik berita sekarang" boleh dipakai lagi; 0 bila sudah boleh.
     */
    private function sisaJedaTarik(): int
    {
        $mulai = Cache::get(self::KUNCI_JEDA_TARIK);

        if ($mulai === null) {
            return 0;
        }

        return (int) min(self::JEDA_TARIK_DETIK, max(1, self::JEDA_TARIK_DETIK - (now()->getTimestamp() - $mulai)));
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
            'jedaMuatUlang' => $muatUlang->sisaJeda(),
            'jedaTarik' => $this->sisaJedaTarik(),
            'tarikMulai' => Cache::get(self::KUNCI_JEDA_TARIK),
            'riwayat' => SinkronLog::query()->latest('mulai_at')->latest('id')->limit(10)->get(),
        ]);
    }
}
