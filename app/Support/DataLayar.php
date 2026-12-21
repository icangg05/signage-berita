<?php

namespace App\Support;

use App\Models\Berita;
use App\Models\SinkronLog;

/**
 * Data yang dikirim ke layar: berita yang tayang, pengaturan pemutaran, dan penanda perubahan.
 *
 * `versi` berubah setiap kali isi tayangan atau pengaturan berubah; layar memeriksanya berkala dan hanya
 * mengunduh data lengkap bila berbeda. `build` berubah saat aset front-end dibangun ulang, sebagai tanda
 * layar perlu memuat ulang halaman. `muat_ulang` berubah saat admin menekan "Muat ulang layar"; layar yang
 * melihatnya berubah langsung memuat ulang halaman.
 */
class DataLayar
{
    public const ZONA = 'Asia/Makassar';

    public function __construct(private Pengaturan $pengaturan, private MuatUlangLayar $muatUlang) {}

    /**
     * @return array{versi: string, build: string, muat_ulang: string|null, diperbarui: string|null, pengaturan: array<string, int|bool>, berita: list<array<string, mixed>>}
     */
    public function lengkap(): array
    {
        $isi = [
            'pengaturan' => $this->pengaturan->untukLayar(),
            'berita' => Berita::query()
                ->tayang()
                ->limit($this->pengaturan->ambil('jumlah_berita'))
                ->get()
                ->map(fn (Berita $berita): array => $this->berita($berita))
                ->all(),
        ];

        return [
            'versi' => substr(sha1(json_encode($isi)), 0, 16),
            'build' => self::build(),
            'muat_ulang' => $this->muatUlang->token(),
            'diperbarui' => SinkronLog::terakhirBerhasil()?->selesai_at?->timezone(self::ZONA)->toIso8601String(),
            ...$isi,
        ];
    }

    /**
     * Ringkasan kecil untuk pemeriksaan berkala.
     *
     * @return array{versi: string, build: string, muat_ulang: string|null, diperbarui: string|null}
     */
    public function ringkas(): array
    {
        $lengkap = $this->lengkap();

        return [
            'versi' => $lengkap['versi'],
            'build' => $lengkap['build'],
            'muat_ulang' => $lengkap['muat_ulang'],
            'diperbarui' => $lengkap['diperbarui'],
        ];
    }

    /**
     * Sidik aset front-end. "dev" saat Vite dev server berjalan.
     */
    public static function build(): string
    {
        if (is_file(public_path('hot'))) {
            return 'dev';
        }

        $manifest = public_path('build/manifest.json');

        return is_file($manifest) ? substr((string) md5_file($manifest), 0, 12) : 'tanpa-build';
    }

    /**
     * @return array<string, mixed>
     */
    private function berita(Berita $berita): array
    {
        $terbit = $berita->terbit_at->timezone(self::ZONA)->locale('id');

        return [
            'id' => $berita->id,
            'judul' => $berita->judul,
            'kategori' => $berita->kategori,
            'terbit' => $terbit->toIso8601String(),
            'tanggal' => $terbit->translatedFormat('l, j F Y'),
            'jam' => $terbit->format('H.i'),
            'sampul' => $berita->alamatSampul(),
            'foto' => $berita->alamatFoto(),
            'isi_html' => $berita->isi_html,
            'jumlah_kata' => $berita->jumlah_kata,
        ];
    }
}
