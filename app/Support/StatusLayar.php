<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Kapan tiap layar terakhir menghubungi server, untuk kartu "Video wall" di Beranda admin.
 *
 * Layar memanggil /api/layar/perintah setiap 5 detik, dan setiap panggilan mencatat waktunya per alamat IP.
 * Pratinjau di Beranda memanggil dengan `?pratinjau=1` dan tidak dicatat. Layar dianggap terhubung bila terakhir
 * terlihat paling lama BATAS_DETIK yang lalu: cukup singkat supaya layar mati cepat ketahuan, tetapi masih memberi
 * ruang satu panggilan yang terlewat atau terlambat. Catatan yang lebih tua dari SIMPAN_HARI dibuang.
 */
class StatusLayar
{
    public const KUNCI = 'layar:terhubung';

    public const BATAS_DETIK = 15;

    private const SIMPAN_HARI = 7;

    public function catat(string $ip): void
    {
        $sekarang = now()->getTimestamp();
        $batasSimpan = $sekarang - self::SIMPAN_HARI * 86_400;

        $catatan = array_filter($this->catatan(), fn (int $waktu): bool => $waktu >= $batasSimpan);
        $catatan[$ip] = $sekarang;

        Cache::forever(self::KUNCI, $catatan);
    }

    /**
     * Semua layar yang tercatat, yang terakhir terlihat lebih dulu.
     *
     * @return list<array{ip: string, terakhir: CarbonImmutable, terhubung: bool}>
     */
    public function daftar(): array
    {
        $catatan = $this->catatan();
        arsort($catatan);
        $batas = now()->getTimestamp() - self::BATAS_DETIK;

        return array_map(
            fn (string|int $ip, int $waktu): array => [
                'ip' => (string) $ip,
                'terakhir' => CarbonImmutable::createFromTimestamp($waktu),
                'terhubung' => $waktu >= $batas,
            ],
            array_keys($catatan),
            array_values($catatan),
        );
    }

    /**
     * @return array<string, int>
     */
    private function catatan(): array
    {
        $catatan = Cache::get(self::KUNCI);

        return is_array($catatan) ? $catatan : [];
    }
}
