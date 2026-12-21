<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Perintah "muat ulang layar" dari panel admin, cadangan bila tayangan perlu disegarkan tanpa ke PC wall.
 *
 * Perintah disimpan sebagai token (waktu permintaan) di tabel pengaturan. Layar membaca token ini setiap 10 detik
 * lewat /api/layar/perintah; bila berbeda dari token saat halaman dibuka, layar langsung memuat ulang halaman.
 * Kunci ini sengaja di luar Pengaturan::BAWAAN supaya tidak muncul di form dan tidak mengubah `versi`.
 *
 * Antarperintah ada jeda JEDA_DETIK, berlaku untuk semua admin, supaya wall tidak dimuat ulang beruntun.
 */
class MuatUlangLayar
{
    public const KUNCI = 'muat_ulang_layar';

    public const JEDA_DETIK = 10;

    /**
     * Mencatat perintah baru dan mengembalikan tokennya; null bila perintah sebelumnya belum lewat JEDA_DETIK.
     */
    public function minta(): ?string
    {
        if ($this->sisaJeda() > 0) {
            return null;
        }

        $sekarang = now();
        $token = $sekarang->format('Y-m-d\TH:i:s.uP');

        DB::table('pengaturan')->upsert(
            [['kunci' => self::KUNCI, 'nilai' => json_encode($token), 'created_at' => $sekarang, 'updated_at' => $sekarang]],
            ['kunci'],
            ['nilai', 'updated_at'],
        );

        return $token;
    }

    /**
     * Token perintah terakhir; null bila belum pernah diminta.
     */
    public function token(): ?string
    {
        $nilai = DB::table('pengaturan')->where('kunci', self::KUNCI)->value('nilai');

        return $nilai === null ? null : json_decode($nilai, true);
    }

    /**
     * Detik sampai perintah berikutnya boleh dikirim; 0 bila sudah boleh.
     */
    public function sisaJeda(): int
    {
        $terakhir = $this->terakhir();

        if ($terakhir === null) {
            return 0;
        }

        $lewat = $terakhir->diffInSeconds(now());

        return (int) min(self::JEDA_DETIK, max(0, ceil(self::JEDA_DETIK - $lewat)));
    }

    /**
     * Waktu perintah terakhir; null bila belum pernah diminta.
     */
    public function terakhir(): ?CarbonImmutable
    {
        $token = $this->token();

        return $token === null ? null : CarbonImmutable::parse($token);
    }
}
