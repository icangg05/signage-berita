<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\SinkronLog;
use App\Support\MuatUlangLayar;
use App\Support\Pengaturan;
use App\Support\StatusLayar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayarApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_hanya_mengirim_berita_tayang_terbaru_sejumlah_pengaturan(): void
    {
        app(Pengaturan::class)->simpan(['jumlah_berita' => 3]);

        $terbaru = Berita::factory()->create(['terbit_at' => now()->subHour()]);
        Berita::factory()->tersembunyi()->create(['terbit_at' => now()->subMinutes(10)]);
        Berita::factory()->create(['terbit_at' => now()->subHours(2)]);
        Berita::factory()->create(['terbit_at' => now()->subHours(3)]);
        $terlama = Berita::factory()->create(['terbit_at' => now()->subDays(3)]);

        $respons = $this->getJson('/api/layar')->assertOk();

        $this->assertStringContainsString('no-store', $respons->headers->get('Cache-Control'));
        $respons->assertJsonCount(3, 'berita')
            ->assertJsonPath('berita.0.id', $terbaru->id)
            ->assertJsonMissingPath('pengaturan.api_utama')
            ->assertJsonPath('pengaturan.panel_kolom', 4)
            ->assertJsonPath('pengaturan.tanpa_bezel', false);

        $this->assertNotContains($terlama->id, array_column($respons->json('berita'), 'id'));
    }

    public function test_tanggal_dan_jam_dalam_wita_berbahasa_indonesia(): void
    {
        Berita::factory()->create(['terbit_at' => '2026-12-21 04:09:14']);

        $this->getJson('/api/layar')
            ->assertJsonPath('berita.0.tanggal', 'Senin, 21 Desember 2026')
            ->assertJsonPath('berita.0.jam', '12.09')
            ->assertJsonPath('berita.0.terbit', '2026-12-21T12:09:14+08:00');
    }

    public function test_gambar_lokal_memakai_alamat_relatif(): void
    {
        Berita::factory()->create([
            'sampul_lokal' => 'berita/1/sampul.jpg',
            'foto' => [
                ['url' => 'https://b.test/a.jpg', 'lokal' => 'berita/1/a.jpg'],
                ['url' => 'https://b.test/b.jpg', 'lokal' => null],
            ],
        ]);

        $this->getJson('/api/layar')
            ->assertJsonPath('berita.0.sampul', '/storage/berita/1/sampul.jpg')
            ->assertJsonPath('berita.0.foto', ['/storage/berita/1/a.jpg', 'https://b.test/b.jpg']);
    }

    public function test_versi_berubah_saat_pengaturan_atau_berita_berubah(): void
    {
        $berita = Berita::factory()->create();

        $awal = $this->getJson('/api/layar/versi')->assertOk()->json('versi');

        app(Pengaturan::class)->simpan(['durasi_sampul_detik' => 12]);
        $setelahPengaturan = $this->getJson('/api/layar/versi')->json('versi');

        $berita->update(['tampil' => false]);
        $setelahBerita = $this->getJson('/api/layar/versi')->json('versi');

        $this->assertNotSame($awal, $setelahPengaturan);
        $this->assertNotSame($setelahPengaturan, $setelahBerita);
    }

    public function test_versi_menyertakan_waktu_sinkron_terakhir_yang_berhasil(): void
    {
        SinkronLog::create(['mulai_at' => now(), 'selesai_at' => '2026-12-22 02:35:00', 'status' => SinkronLog::BERHASIL]);
        SinkronLog::create(['mulai_at' => now(), 'selesai_at' => '2026-12-22 03:00:00', 'status' => SinkronLog::GAGAL]);

        $this->getJson('/api/layar/versi')
            ->assertJsonPath('diperbarui', '2026-12-22T10:35:00+08:00')
            ->assertJsonStructure(['versi', 'build', 'diperbarui']);
    }

    public function test_perintah_muat_ulang_sampai_ke_layar_tanpa_mengubah_versi(): void
    {
        Berita::factory()->create();
        $this->travelTo('2026-12-22 02:42:10');

        $awal = $this->getJson('/api/layar/versi')->json('versi');
        $respons = $this->getJson('/api/layar/perintah')->assertExactJson(['muat_ulang' => null]);
        $this->assertStringContainsString('no-store', $respons->headers->get('Cache-Control'));

        app(MuatUlangLayar::class)->minta();

        $this->getJson('/api/layar/perintah')->assertExactJson(['muat_ulang' => '2026-12-22T02:42:10.000000+00:00']);
        $this->getJson('/api/layar')->assertJsonPath('muat_ulang', '2026-12-22T02:42:10.000000+00:00');
        $this->getJson('/api/layar/versi')->assertJsonPath('versi', $awal);
    }

    public function test_perintah_mencatat_layar_yang_terhubung(): void
    {
        $this->travelTo('2026-12-22 02:42:10');

        $this->getJson('/api/layar/perintah', ['REMOTE_ADDR' => '192.168.1.20'])->assertOk();

        $daftar = app(StatusLayar::class)->daftar();
        $this->assertCount(1, $daftar);
        $this->assertSame('192.168.1.20', $daftar[0]['ip']);
        $this->assertSame('2026-12-22 02:42:10', $daftar[0]['terakhir']->utc()->format('Y-m-d H:i:s'));
        $this->assertTrue($daftar[0]['terhubung']);
    }

    public function test_pratinjau_admin_tidak_dihitung_sebagai_layar(): void
    {
        $this->getJson('/api/layar/perintah?pratinjau=1')->assertOk()->assertJsonStructure(['muat_ulang']);

        $this->assertSame([], app(StatusLayar::class)->daftar());
    }

    public function test_layar_dianggap_terputus_setelah_lewat_batas(): void
    {
        $this->getJson('/api/layar/perintah')->assertOk();
        $this->travel(StatusLayar::BATAS_DETIK + 1)->seconds();

        $this->assertFalse(app(StatusLayar::class)->daftar()[0]['terhubung']);
    }

    public function test_halaman_layar_tidak_disimpan_peramban_dan_membawa_token_muat_ulang(): void
    {
        $this->withoutVite();
        $this->travelTo('2026-12-22 02:42:10');
        app(MuatUlangLayar::class)->minta();

        $respons = $this->get('/')->assertOk()->assertSee('2026-12-22T02:42:10.000000+00:00');

        $this->assertStringContainsString('no-store', $respons->headers->get('Cache-Control'));
    }

    public function test_halaman_layar_menyematkan_data_awal(): void
    {
        $this->withoutVite();
        $berita = Berita::factory()->create(['judul' => 'Wali Kota Resmikan Taman Kota']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Wali Kota Resmikan Taman Kota');
    }
}
