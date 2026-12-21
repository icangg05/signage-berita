<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HalamanGalatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/uji-galat/{kode}', function (int $kode) {
            abort($kode, '', $kode === 429 ? ['Retry-After' => 15] : []);
        });
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function halamanGalat(): array
    {
        return [
            '401' => [401, 'Perlu masuk dulu'],
            '402' => [402, 'Akses belum tersedia'],
            '403' => [403, 'Akses ditolak'],
            '405' => [405, 'Cara membuka halaman tidak didukung'],
            '413' => [413, 'Data terlalu besar'],
            '419' => [419, 'Sesi sudah habis'],
            '429' => [429, 'Terlalu banyak permintaan'],
            '500' => [500, 'Terjadi gangguan di server'],
            '503' => [503, 'Layar sedang diperbarui'],
            'cadangan 4xx' => [418, 'Permintaan tidak dapat diproses'],
            'cadangan 5xx' => [502, 'Terjadi gangguan di server'],
        ];
    }

    #[DataProvider('halamanGalat')]
    public function test_setiap_galat_memakai_halaman_bertema_sistem(int $kode, string $judul): void
    {
        $this->get("/uji-galat/{$kode}")
            ->assertStatus($kode)
            ->assertSee($judul)
            ->assertSee("Kode galat {$kode}")
            ->assertSee('Berita Kota Kendari')
            ->assertSee('fonts/exo-2/exo-2-latin.woff2')
            ->assertDontSee('/build/assets/', false);
    }

    public function test_alamat_yang_tidak_ada_ditampilkan_di_halaman_404(): void
    {
        $this->get('/berita-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('/berita-yang-tidak-ada')
            ->assertSee(route('layar'), false)
            ->assertDontSee('http-equiv="refresh"', false);
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function galatYangMencobaLagi(): array
    {
        return [
            '429 mengikuti Retry-After' => [429, 15],
            '500' => [500, 30],
            '502' => [502, 30],
            '503' => [503, 30],
        ];
    }

    #[DataProvider('galatYangMencobaLagi')]
    public function test_galat_server_dan_pembatasan_mencoba_lagi_sendiri(int $kode, int $detik): void
    {
        $this->get("/uji-galat/{$kode}")
            ->assertStatus($kode)
            ->assertSee('<meta http-equiv="refresh" content="'.$detik.'">', false)
            ->assertSee("Dicoba lagi otomatis setiap {$detik} detik");
    }
}
