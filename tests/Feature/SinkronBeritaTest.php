<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\SinkronLog;
use App\Support\DataLayar;
use App\Support\Pengaturan;
use App\Support\SinkronBerita;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SinkronBeritaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function postsContoh(): array
    {
        return json_decode(file_get_contents(base_path('tests/Fixtures/wp-posts.json')), true);
    }

    private function gambarPalsu(): string
    {
        return str_repeat('JPEGDATA', 1024);
    }

    /**
     * @param  list<array<string, mixed>>|null  $posts
     */
    private function palsukanApi(?array $posts = null, int $statusGambar = 200): void
    {
        Http::fake([
            'berita.kendarikota.go.id/wp-json/*' => Http::response($posts ?? $this->postsContoh()),
            'berita.kendarikota.go.id/wp-content/*' => Http::response($this->gambarPalsu(), $statusGambar, ['Content-Type' => 'image/jpeg']),
        ]);
    }

    private function jumlahPermintaanGambar(): int
    {
        return Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/wp-content/'))->count();
    }

    public function test_menyimpan_berita_dari_api_dan_menyalin_gambarnya(): void
    {
        $this->palsukanApi();

        $log = app(SinkronBerita::class)->jalankan();

        $this->assertSame(SinkronLog::BERHASIL, $log->status);
        $this->assertSame('utama', $log->sumber);
        $this->assertSame(2, $log->jumlah_total);
        $this->assertSame(2, $log->jumlah_baru);
        $this->assertNull($log->pesan);

        $berita = Berita::findOrFail(72469);

        $this->assertSame('Pemkot Kendari Terima LHP BPK Semester II 2026, Jadi Bahan Evaluasi Perbaikan Layanan Publik', $berita->judul);
        $this->assertSame('Berita', $berita->kategori);
        $this->assertSame('2026-12-21 04:09:14', $berita->terbit_at->utc()->format('Y-m-d H:i:s'));
        $this->assertStringNotContainsString('<figure', $berita->isi_html);
        $this->assertStringNotContainsString('<img', $berita->isi_html);
        $this->assertStringNotContainsString('class=', $berita->isi_html);
        $this->assertSame(398, $berita->jumlah_kata);
        $this->assertStringEndsWith('-1638x2048.jpeg', $berita->sampul_url);
        $this->assertCount(6, $berita->foto);

        Storage::disk('public')->assertExists($berita->sampul_lokal);

        foreach ($berita->foto as $foto) {
            $this->assertNotNull($foto['lokal']);
            Storage::disk('public')->assertExists($foto['lokal']);
        }

        $this->assertStringStartsWith('/storage/berita/72469/', $berita->alamatSampul());
    }

    public function test_sinkron_ulang_mempertahankan_sakelar_tampil_dan_tidak_mengunduh_ulang(): void
    {
        $this->palsukanApi();
        app(SinkronBerita::class)->jalankan();
        $unduhanPertama = $this->jumlahPermintaanGambar();

        Berita::whereKey(72479)->update(['tampil' => false]);

        $log = app(SinkronBerita::class)->jalankan();

        $this->assertSame(SinkronLog::BERHASIL, $log->status);
        $this->assertSame(0, $log->jumlah_baru);
        $this->assertFalse(Berita::findOrFail(72479)->tampil);
        $this->assertTrue(Berita::findOrFail(72469)->tampil);
        $this->assertSame($unduhanPertama, $this->jumlahPermintaanGambar());
    }

    public function test_gambar_berita_antre_ikut_disalin(): void
    {
        app(Pengaturan::class)->simpan(['jumlah_berita' => 1]);
        $this->palsukanApi();

        app(SinkronBerita::class)->jalankan();

        $semua = Berita::all();
        $this->assertCount(2, $semua);
        $this->assertCount(1, app(DataLayar::class)->lengkap()['berita']);

        foreach ($semua as $berita) {
            $this->assertNotNull($berita->sampul_lokal, "Sampul berita {$berita->id} belum tersalin.");
            Storage::disk('public')->assertExists($berita->sampul_lokal);

            foreach ($berita->foto as $foto) {
                $this->assertNotNull($foto['lokal'], "Foto berita {$berita->id} belum tersalin.");
            }
        }
    }

    public function test_berita_yang_keluar_dari_daftar_terbaru_dibuang_beserta_gambarnya(): void
    {
        app(Pengaturan::class)->simpan(['jumlah_berita' => 2]);
        Berita::factory()->create(['id' => 555]);
        Storage::disk('public')->put('berita/555/lama.jpg', 'x');

        $this->palsukanApi();
        app(SinkronBerita::class)->jalankan();

        $this->assertNull(Berita::find(555));
        Storage::disk('public')->assertMissing('berita/555/lama.jpg');
        $this->assertSame(2, Berita::count());
    }

    public function test_jawaban_yang_terlalu_pendek_tidak_membuang_berita_lama(): void
    {
        Berita::factory()->create(['id' => 555]);

        $this->palsukanApi();
        app(SinkronBerita::class)->jalankan();

        $this->assertNotNull(Berita::find(555));
        $this->assertSame(3, Berita::count());
    }

    public function test_api_gagal_mempertahankan_data_lama_dan_mencatat_galat(): void
    {
        $lama = Berita::factory()->create();

        Http::fake(['*' => Http::response('Service Unavailable', 503)]);

        $log = app(SinkronBerita::class)->jalankan();

        $this->assertSame(SinkronLog::GAGAL, $log->status);
        $this->assertStringContainsString('HTTP 503', $log->pesan);
        $this->assertNotNull($log->selesai_at);
        $this->assertTrue($lama->fresh()->exists);
    }

    public function test_beralih_ke_api_cadangan_yang_membungkus_data(): void
    {
        app(Pengaturan::class)->simpan(['api_cadangan' => 'https://relay.test/uji-coba/berita']);

        Http::fake([
            'berita.kendarikota.go.id/wp-json/*' => Http::response('<html>Attention Required! | Cloudflare</html>', 403),
            'relay.test/*' => Http::response(['ok' => true, 'fetch_status' => 'success', 'data' => $this->postsContoh()]),
            'berita.kendarikota.go.id/wp-content/*' => Http::response($this->gambarPalsu(), 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $log = app(SinkronBerita::class)->jalankan();

        $this->assertSame(SinkronLog::BERHASIL, $log->status);
        $this->assertSame('cadangan', $log->sumber);
        $this->assertSame(2, Berita::count());
    }

    public function test_jawaban_bukan_daftar_berita_dianggap_gagal(): void
    {
        Http::fake(['*' => Http::response('<html>Halaman</html>', 200, ['Content-Type' => 'text/html'])]);

        $log = app(SinkronBerita::class)->jalankan();

        $this->assertSame(SinkronLog::GAGAL, $log->status);
        $this->assertStringContainsString('bukan daftar berita', $log->pesan);
    }

    public function test_gambar_yang_gagal_diunduh_dimuat_dari_alamat_sumber(): void
    {
        $this->palsukanApi(statusGambar: 404);

        $log = app(SinkronBerita::class)->jalankan();

        $this->assertSame(SinkronLog::BERHASIL, $log->status);
        $this->assertStringContainsString('gambar belum tersalin', $log->pesan);

        $berita = Berita::findOrFail(72469);

        $this->assertNull($berita->sampul_lokal);
        $this->assertSame($berita->sampul_url, app(DataLayar::class)->lengkap()['berita'][1]['sampul']);
    }

    public function test_penarikan_dilewati_saat_penarikan_lain_berjalan(): void
    {
        Http::fake();
        $kuncian = Cache::lock('sinkron-berita', 60);
        $kuncian->get();

        $this->assertNull(app(SinkronBerita::class)->jalankan());

        Http::assertNothingSent();
        $kuncian->release();
    }

    public function test_penarikan_yang_terhenti_ditandai_gagal(): void
    {
        $terhenti = SinkronLog::create(['mulai_at' => now()->subHour(), 'status' => SinkronLog::BERJALAN]);
        $this->palsukanApi();

        app(SinkronBerita::class)->jalankan();

        $this->assertSame(SinkronLog::GAGAL, $terhenti->fresh()->status);
    }
}
