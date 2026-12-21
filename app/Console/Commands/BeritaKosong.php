<?php

namespace App\Console\Commands;

use App\Models\Berita;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Dipakai docker/entrypoint.sh untuk memutuskan perlu tidaknya sinkron awal saat kontainer start.
 * Kode keluar 0 berarti tabel berita masih kosong.
 */
#[Signature('berita:kosong')]
#[Description('Keluar dengan kode 0 bila belum ada berita tersimpan')]
class BeritaKosong extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        return Berita::query()->exists() ? self::FAILURE : self::SUCCESS;
    }
}
