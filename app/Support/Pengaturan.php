<?php

namespace App\Support;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Pengaturan layar dan sinkron yang diubah dari panel admin (bukan .env). Kunci yang belum pernah disimpan
 * memakai nilai di BAWAAN. Scoped: dibaca sekali per request atau perintah.
 */
#[Scoped]
class Pengaturan
{
    public const API_BAWAAN = 'https://berita.kendarikota.go.id/wp-json/wp/v2/posts';

    /**
     * Pilihan jarak penarikan (menit => label). Penarikan jatuh tepat di jam dinding, lihat JadwalSinkron.
     *
     * @var array<int, string>
     */
    public const PILIHAN_INTERVAL = [5 => '5 menit', 15 => '15 menit', 30 => '30 menit', 60 => '1 jam'];

    /**
     * Nilai bawaan, juga nilai tombol "Reset ke bawaan" di admin.
     *
     * @var array<string, int|bool|string>
     */
    public const BAWAAN = [
        'jumlah_berita' => 10,
        'interval_sinkron_menit' => 15,
        'durasi_sampul_detik' => 8,
        'kecepatan_baca_kpm' => 250,
        'gulir_min_detik' => 20,
        'gulir_maks_detik' => 240,
        'ganti_foto_detik' => 8,
        'api_utama' => self::API_BAWAAN,
        'api_cadangan' => '',
        'panel_kolom' => 4,
        'panel_baris' => 3,
        'tanpa_bezel' => false,
        'garis_kalibrasi' => false,
    ];

    /**
     * Nama tiap pengaturan di form admin dan di pesan validasi.
     *
     * @var array<string, string>
     */
    public const LABEL = [
        'jumlah_berita' => 'Jumlah berita',
        'interval_sinkron_menit' => 'Jarak penarikan',
        'durasi_sampul_detik' => 'Lama sampul',
        'kecepatan_baca_kpm' => 'Kecepatan baca',
        'gulir_min_detik' => 'Lama baca paling singkat',
        'gulir_maks_detik' => 'Lama baca paling lama',
        'ganti_foto_detik' => 'Ganti foto setiap',
        'api_utama' => 'Alamat API utama',
        'api_cadangan' => 'Alamat API cadangan',
        'panel_kolom' => 'Jumlah kolom panel',
        'panel_baris' => 'Jumlah baris panel',
        'tanpa_bezel' => 'Layar tanpa bezel',
        'garis_kalibrasi' => 'Garis kalibrasi',
    ];

    /**
     * Menu di halaman Pengaturan admin (slug => kunci). Tombol "Reset ke bawaan" mengembalikan kunci satu menu.
     *
     * @var array<string, list<string>>
     */
    public const KELOMPOK = [
        'pemutaran' => [
            'jumlah_berita', 'durasi_sampul_detik', 'kecepatan_baca_kpm', 'gulir_min_detik', 'gulir_maks_detik',
            'ganti_foto_detik',
        ],
        'penarikan' => ['interval_sinkron_menit', 'api_utama', 'api_cadangan'],
        'layar' => ['panel_kolom', 'panel_baris', 'tanpa_bezel', 'garis_kalibrasi'],
    ];

    /**
     * Kunci yang ikut dikirim ke layar (yang lain hanya dipakai server).
     */
    private const UNTUK_LAYAR = [
        'durasi_sampul_detik', 'kecepatan_baca_kpm', 'gulir_min_detik', 'gulir_maks_detik',
        'ganti_foto_detik', 'panel_kolom', 'panel_baris', 'tanpa_bezel', 'garis_kalibrasi',
    ];

    /**
     * @var array<string, int|bool|string>|null
     */
    private ?array $nilai = null;

    /**
     * Aturan validasi untuk form admin.
     *
     * @return array<string, list<string>>
     */
    public static function aturan(): array
    {
        return [
            'jumlah_berita' => ['required', 'integer', 'min:1', 'max:30'],
            'interval_sinkron_menit' => ['required', 'integer', 'in:'.implode(',', array_keys(self::PILIHAN_INTERVAL))],
            'durasi_sampul_detik' => ['required', 'integer', 'min:3', 'max:60'],
            'kecepatan_baca_kpm' => ['required', 'integer', 'min:60', 'max:400'],
            'gulir_min_detik' => ['required', 'integer', 'min:5', 'max:300'],
            'gulir_maks_detik' => ['required', 'integer', 'min:20', 'max:900', 'gte:gulir_min_detik'],
            'ganti_foto_detik' => ['required', 'integer', 'min:3', 'max:60'],
            'api_utama' => ['required', 'url:http,https', 'max:500'],
            'api_cadangan' => ['nullable', 'url:http,https', 'max:500'],
            'panel_kolom' => ['required', 'integer', 'min:1', 'max:8'],
            'panel_baris' => ['required', 'integer', 'min:1', 'max:6'],
            'tanpa_bezel' => ['boolean'],
            'garis_kalibrasi' => ['boolean'],
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia untuk aturan().
     *
     * @return array<string, string|array<string, string>>
     */
    public static function pesanValidasi(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'min' => ['numeric' => ':attribute paling kecil :min.', 'string' => ':attribute paling sedikit :min karakter.'],
            'max' => ['numeric' => ':attribute paling besar :max.', 'string' => ':attribute paling panjang :max karakter.'],
            'gte' => ':attribute tidak boleh lebih kecil dari :value.',
            'url' => ':attribute harus alamat web lengkap yang diawali http:// atau https://.',
            'boolean' => ':attribute harus ya atau tidak.',
            'in' => ':attribute harus salah satu pilihan yang tersedia.',
        ];
    }

    /**
     * Semua pengaturan: nilai tersimpan menimpa bawaan.
     *
     * @return array<string, int|bool|string>
     */
    public function semua(): array
    {
        if ($this->nilai === null) {
            $tersimpan = DB::table('pengaturan')->pluck('nilai', 'kunci')
                ->map(fn (string $json): mixed => json_decode($json, true))
                ->only(array_keys(self::BAWAAN))
                ->all();

            $this->nilai = $this->rapikan(array_merge(self::BAWAAN, $tersimpan));
        }

        return $this->nilai;
    }

    public function ambil(string $kunci): int|bool|string
    {
        if (! array_key_exists($kunci, self::BAWAAN)) {
            throw new InvalidArgumentException("Pengaturan [{$kunci}] tidak dikenal.");
        }

        return $this->semua()[$kunci];
    }

    /**
     * Menyimpan sebagian atau semua pengaturan. Nilai diharapkan sudah divalidasi dengan aturan().
     *
     * @param  array<string, mixed>  $nilai
     */
    public function simpan(array $nilai): void
    {
        $nilai = $this->rapikan(array_intersect_key($nilai, self::BAWAAN));
        $sekarang = now();

        DB::table('pengaturan')->upsert(
            collect($nilai)->map(fn (mixed $isi, string $kunci): array => [
                'kunci' => $kunci,
                'nilai' => json_encode($isi),
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ])->values()->all(),
            ['kunci'],
            ['nilai', 'updated_at'],
        );

        $this->nilai = array_merge($this->semua(), $nilai);
    }

    /**
     * Pengaturan yang dibutuhkan layar.
     *
     * @return array<string, int|bool>
     */
    public function untukLayar(): array
    {
        return array_intersect_key($this->semua(), array_flip(self::UNTUK_LAYAR));
    }

    /**
     * Menyamakan tipe tiap nilai dengan tipe bawaannya (form dan JSON bisa mengirim angka sebagai teks).
     *
     * @param  array<string, mixed>  $nilai
     * @return array<string, int|bool|string>
     */
    private function rapikan(array $nilai): array
    {
        foreach ($nilai as $kunci => $isi) {
            $nilai[$kunci] = match (gettype(self::BAWAAN[$kunci])) {
                'integer' => (int) $isi,
                'boolean' => filter_var($isi, FILTER_VALIDATE_BOOLEAN),
                default => trim((string) $isi),
            };
        }

        // Nilai lama dari sebelum ada pilihan tetap (misalnya 10 menit) dibulatkan ke pilihan terdekat di atasnya.
        if (isset($nilai['interval_sinkron_menit']) && ! isset(self::PILIHAN_INTERVAL[$nilai['interval_sinkron_menit']])) {
            $nilai['interval_sinkron_menit'] = collect(array_keys(self::PILIHAN_INTERVAL))
                ->first(fn (int $menit): bool => $menit >= $nilai['interval_sinkron_menit'], 60);
        }

        return $nilai;
    }
}
