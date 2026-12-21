<?php

namespace App\Models;

use Database\Factories\BeritaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Salinan lokal satu berita dari portal berita. `id` sama dengan id WordPress.
 *
 * @property int $id
 * @property string $judul
 * @property string $kategori
 * @property string|null $penulis
 * @property string|null $tautan
 * @property Carbon $terbit_at
 * @property Carbon|null $diubah_at
 * @property string $isi_html
 * @property int $jumlah_kata
 * @property string|null $sampul_url
 * @property string|null $sampul_lokal
 * @property list<array{url: string, lokal: string|null}> $foto
 * @property bool $tampil
 */
#[Table(name: 'berita', incrementing: false)]
#[Fillable([
    'id', 'judul', 'kategori', 'penulis', 'tautan', 'terbit_at', 'diubah_at', 'isi_html', 'jumlah_kata',
    'sampul_url', 'sampul_lokal', 'foto', 'tampil',
])]
class Berita extends Model
{
    /** @use HasFactory<BeritaFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'terbit_at' => 'datetime',
            'diubah_at' => 'datetime',
            'foto' => 'array',
            'tampil' => 'boolean',
            'jumlah_kata' => 'integer',
        ];
    }

    /**
     * Berita yang boleh tayang, terbaru lebih dulu.
     */
    #[Scope]
    protected function tayang(Builder $query): void
    {
        $query->where('tampil', true)->orderByDesc('terbit_at')->orderByDesc('id');
    }

    /**
     * Alamat sampul untuk peramban: salinan lokal bila sudah diunduh, selain itu alamat sumber.
     * Jalur lokal sengaja relatif terhadap root situs supaya tetap benar saat layar dibuka lewat IP LAN.
     */
    public function alamatSampul(): ?string
    {
        return $this->sampul_lokal ? '/storage/'.$this->sampul_lokal : $this->sampul_url;
    }

    /**
     * Alamat foto dokumentasi untuk peramban, dengan aturan yang sama seperti sampul.
     *
     * @return list<string>
     */
    public function alamatFoto(): array
    {
        return collect($this->foto ?? [])
            ->map(fn (array $foto): string => filled($foto['lokal'] ?? null) ? '/storage/'.$foto['lokal'] : $foto['url'])
            ->values()
            ->all();
    }
}
