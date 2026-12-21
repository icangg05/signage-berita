<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Perintah "muat ulang layar" dari panel admin, cadangan bila tayangan perlu disegarkan tanpa ke PC wall.
 *
 * Perintah disimpan sebagai token (waktu permintaan) di tabel pengaturan. Layar ikut membaca token ini lewat
 * pemeriksaan berkala; bila berbeda dari token saat halaman dibuka, layar langsung memuat ulang halaman.
 * Kunci ini sengaja di luar Pengaturan::BAWAAN supaya tidak muncul di form dan tidak mengubah `versi`.
 */
class MuatUlangLayar
{
    public const KUNCI = 'muat_ulang_layar';

    /**
     * Mencatat perintah baru dan mengembalikan tokennya.
     */
    public function minta(): string
    {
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
     * Waktu perintah terakhir; null bila belum pernah diminta.
     */
    public function terakhir(): ?CarbonImmutable
    {
        $token = $this->token();

        return $token === null ? null : CarbonImmutable::parse($token);
    }
}
