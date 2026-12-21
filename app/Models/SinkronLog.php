<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Catatan satu kali penarikan berita.
 *
 * @property int $id
 * @property Carbon $mulai_at
 * @property Carbon|null $selesai_at
 * @property string $status berjalan | berhasil | gagal
 * @property string|null $sumber utama | cadangan
 * @property int $jumlah_baru
 * @property int $jumlah_total
 * @property string|null $pesan
 */
#[Table(name: 'sinkron_log')]
#[Fillable(['mulai_at', 'selesai_at', 'status', 'sumber', 'jumlah_baru', 'jumlah_total', 'pesan'])]
class SinkronLog extends Model
{
    public const BERJALAN = 'berjalan';

    public const BERHASIL = 'berhasil';

    public const GAGAL = 'gagal';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mulai_at' => 'datetime',
            'selesai_at' => 'datetime',
            'jumlah_baru' => 'integer',
            'jumlah_total' => 'integer',
        ];
    }

    /**
     * Penarikan berhasil terakhir, untuk penanda "Diperbarui" di layar.
     */
    public static function terakhirBerhasil(): ?self
    {
        return static::query()->where('status', self::BERHASIL)->latest('selesai_at')->first();
    }
}
