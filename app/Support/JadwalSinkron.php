<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Jadwal penarikan berita yang selalu jatuh tepat di jam dinding WITA, bukan dihitung dari penarikan terakhir:
 * 5 menit pada xx.00, xx.05, xx.10, dan seterusnya; 15 menit pada xx.00, xx.15, xx.30, xx.45; 30 menit pada xx.00
 * dan xx.30; 1 jam setiap pergantian jam.
 */
class JadwalSinkron
{
    public const ZONA = 'Asia/Makassar';

    public function __construct(private Pengaturan $pengaturan) {}

    /** Jarak penarikan dalam menit, salah satu kunci Pengaturan::PILIHAN_INTERVAL. */
    public function menit(): int
    {
        return (int) $this->pengaturan->ambil('interval_sinkron_menit');
    }

    /** Apakah menit ini (WITA) adalah salah satu titik penarikan. */
    public function tepatWaktu(CarbonInterface $saat): bool
    {
        return $saat->copy()->setTimezone(self::ZONA)->minute % $this->menit() === 0;
    }

    /** Titik penarikan pertama sesudah $saat, dalam WITA. */
    public function berikutnya(CarbonInterface $saat): CarbonImmutable
    {
        $menit = $this->menit();
        $awalMenit = CarbonImmutable::instance($saat)->setTimezone(self::ZONA)->startOfMinute();
        $lewat = $awalMenit->minute % $menit;

        return $awalMenit->addMinutes($menit - $lewat);
    }
}
