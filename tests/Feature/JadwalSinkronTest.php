<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\SinkronLog;
use App\Support\JadwalSinkron;
use App\Support\Pengaturan;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JadwalSinkronTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Http::fake([
            'berita.kendarikota.go.id/wp-json/*' => Http::response(json_decode(file_get_contents(base_path('tests/Fixtures/wp-posts.json')), true)),
            'berita.kendarikota.go.id/wp-content/*' => Http::response(str_repeat('x', 4096), 200, ['Content-Type' => 'image/jpeg']),
        ]);
    }

    public function test_jadwal_memeriksa_sinkron_tiap_menit(): void
    {
        $acara = collect(app(Schedule::class)->events())
            ->first(fn ($acara): bool => str_contains($acara->command, 'berita:sinkron'));

        $this->assertNotNull($acara);
        $this->assertSame('* * * * *', $acara->expression);
    }

    /**
     * @return array<string, array{int, string, bool}>
     */
    public static function titikJadwal(): array
    {
        return [
            '5 menit pada 10.05' => [5, '10:05', true],
            '5 menit pada 10.10' => [5, '10:10', true],
            '5 menit pada 10.07' => [5, '10:07', false],
            '15 menit pada 10.45' => [15, '10:45', true],
            '15 menit pada 10.00' => [15, '10:00', true],
            '15 menit pada 10.20' => [15, '10:20', false],
            '30 menit pada 10.30' => [30, '10:30', true],
            '30 menit pada 10.15' => [30, '10:15', false],
            '1 jam pada 02.00' => [60, '02:00', true],
            '1 jam pada 02.30' => [60, '02:30', false],
        ];
    }

    #[DataProvider('titikJadwal')]
    public function test_penarikan_hanya_tepat_di_titik_jam_dinding_wita(int $menit, string $jam, bool $menarik): void
    {
        app(Pengaturan::class)->simpan(['interval_sinkron_menit' => $menit]);
        // Catatan lama dibuat sesudah jam dipindah, supaya selalu "kemarin" dari waktu uji, apa pun tanggal hari ini.
        $this->travelTo(Carbon::parse("2026-12-22 {$jam}:00", JadwalSinkron::ZONA));
        SinkronLog::create(['mulai_at' => now()->subDay(), 'status' => SinkronLog::BERHASIL]);

        $this->artisan('berita:sinkron')->assertSuccessful();

        $this->assertSame($menarik ? 2 : 0, Berita::count());
    }

    public function test_satu_titik_jadwal_hanya_menarik_sekali(): void
    {
        app(Pengaturan::class)->simpan(['interval_sinkron_menit' => 15]);
        $this->travelTo(Carbon::parse('2026-12-22 10:15:00', JadwalSinkron::ZONA));
        SinkronLog::create(['mulai_at' => now()->addSeconds(5), 'status' => SinkronLog::BERHASIL]);
        $this->travelTo(Carbon::parse('2026-12-22 10:15:40', JadwalSinkron::ZONA));

        $this->artisan('berita:sinkron')
            ->expectsOutput('Belum waktunya menarik berita.')
            ->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_belum_pernah_menarik_langsung_menarik_di_menit_mana_pun(): void
    {
        app(Pengaturan::class)->simpan(['interval_sinkron_menit' => 60]);
        $this->travelTo(Carbon::parse('2026-12-22 10:07:00', JadwalSinkron::ZONA));

        $this->artisan('berita:sinkron')->assertSuccessful();

        $this->assertSame(2, Berita::count());
    }

    /**
     * @return array<string, array{int, string, string}>
     */
    public static function penarikanBerikutnya(): array
    {
        return [
            '5 menit dari 10.07' => [5, '10:07:30', '10.10'],
            '5 menit tepat 10.10' => [5, '10:10:00', '10.15'],
            '15 menit dari 10.46' => [15, '10:46:10', '11.00'],
            '30 menit dari 10.01' => [30, '10:01:00', '10.30'],
            '1 jam dari 23.20' => [60, '23:20:00', '00.00'],
        ];
    }

    #[DataProvider('penarikanBerikutnya')]
    public function test_waktu_penarikan_berikutnya(int $menit, string $dari, string $harapan): void
    {
        app(Pengaturan::class)->simpan(['interval_sinkron_menit' => $menit]);

        $berikutnya = app(JadwalSinkron::class)->berikutnya(Carbon::parse("2026-12-22 {$dari}", JadwalSinkron::ZONA));

        $this->assertSame($harapan, $berikutnya->format('H.i'));
        $this->assertSame(JadwalSinkron::ZONA, $berikutnya->timezoneName);
    }

    public function test_nilai_lama_di_luar_pilihan_dibulatkan_ke_pilihan_terdekat(): void
    {
        DB::table('pengaturan')->insert(['kunci' => 'interval_sinkron_menit', 'nilai' => json_encode(10)]);

        $this->assertSame(15, app(Pengaturan::class)->ambil('interval_sinkron_menit'));
    }

    public function test_opsi_paksa_mengabaikan_interval(): void
    {
        SinkronLog::create(['mulai_at' => now(), 'status' => SinkronLog::BERHASIL]);

        $this->artisan('berita:sinkron --paksa')->assertSuccessful();

        $this->assertSame(2, Berita::count());
    }

    public function test_berita_kosong_menandai_tabel_kosong(): void
    {
        $this->artisan('berita:kosong')->assertExitCode(0);

        Berita::factory()->create();

        $this->artisan('berita:kosong')->assertExitCode(1);
    }
}
