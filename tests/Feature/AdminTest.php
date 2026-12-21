<?php

namespace Tests\Feature;

use App\Livewire\Admin\Beranda;
use App\Livewire\Admin\DaftarBerita;
use App\Livewire\Admin\GantiSandi;
use App\Livewire\Admin\Masuk;
use App\Livewire\Admin\Pengaturan as HalamanPengaturan;
use App\Models\Berita;
use App\Models\User;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function halamanAdmin(): array
    {
        return [
            'beranda' => ['/admin'],
            'berita' => ['/admin/berita'],
            'pengaturan' => ['/admin/pengaturan'],
            'kata sandi' => ['/admin/kata-sandi'],
        ];
    }

    #[DataProvider('halamanAdmin')]
    public function test_tamu_dialihkan_ke_halaman_masuk(string $alamat): void
    {
        $this->get($alamat)->assertRedirect('/admin/masuk');
    }

    #[DataProvider('halamanAdmin')]
    public function test_admin_yang_masuk_bisa_membuka_halaman(string $alamat): void
    {
        $this->withoutVite();
        Berita::factory()->create();

        $this->actingAs(User::factory()->create())->get($alamat)->assertOk();
    }

    public function test_masuk_dengan_username_dan_kata_sandi(): void
    {
        $admin = User::factory()->create(['username' => 'kominfo', 'password' => 'rahasia-panjang']);

        Livewire::test(Masuk::class)
            ->set('username', 'Kominfo ')
            ->set('password', 'rahasia-panjang')
            ->call('masuk')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.beranda'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_kata_sandi_salah_ditolak_lalu_dikunci_setelah_lima_kali(): void
    {
        User::factory()->create(['username' => 'kominfo', 'password' => 'rahasia-panjang']);
        $halaman = Livewire::test(Masuk::class)->set('username', 'kominfo');

        for ($i = 0; $i < Masuk::MAKS_PERCOBAAN; $i++) {
            $halaman->set('password', 'salah')->call('masuk')->assertHasErrors('username');
        }

        $halaman->set('password', 'rahasia-panjang')->call('masuk');

        $this->assertGuest();
        $this->assertStringStartsWith('Terlalu banyak percobaan', $halaman->errors()->first('username'));
    }

    public function test_pengaturan_divalidasi_dengan_pesan_berbahasa_indonesia(): void
    {
        $this->actingAs(User::factory()->create());

        $halaman = Livewire::test(HalamanPengaturan::class)
            ->set('isian.jumlah_berita', 0)
            ->set('isian.gulir_min_detik', 40)
            ->set('isian.gulir_maks_detik', 20)
            ->call('simpan')
            ->assertHasErrors(['isian.jumlah_berita' => 'min', 'isian.gulir_maks_detik' => 'gte']);

        $this->assertSame('Jumlah berita paling kecil 1.', $halaman->errors()->first('isian.jumlah_berita'));
        $this->assertSame('Lama baca paling lama tidak boleh lebih kecil dari 40.', $halaman->errors()->first('isian.gulir_maks_detik'));
        $this->assertSame(10, app(Pengaturan::class)->ambil('jumlah_berita'));
    }

    public function test_jarak_penarikan_hanya_menerima_pilihan_yang_tersedia(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(HalamanPengaturan::class)
            ->assertSeeHtml('<option value="60"')
            ->set('isian.interval_sinkron_menit', '10')
            ->call('simpan')
            ->assertHasErrors(['isian.interval_sinkron_menit' => 'in'])
            ->set('isian.interval_sinkron_menit', '30')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame(30, app(Pengaturan::class)->ambil('interval_sinkron_menit'));
    }

    public function test_pengaturan_tersimpan_dan_sampai_ke_data_layar(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(HalamanPengaturan::class)
            ->set('isian.jumlah_berita', '5')
            ->set('isian.garis_kalibrasi', true)
            ->set('isian.panel_kolom', '3')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSet('isian.jumlah_berita', 5)
            ->assertNotSet('disimpanPada', null);

        $this->getJson('/api/layar')
            ->assertJsonPath('pengaturan.garis_kalibrasi', true)
            ->assertJsonPath('pengaturan.panel_kolom', 3);
    }

    public function test_alamat_api_baru_harus_lulus_cek_koneksi_sebelum_disimpan(): void
    {
        $this->actingAs(User::factory()->create());
        $relay = 'https://relay.test/berita';
        Http::fake([
            'relay.test/*' => Http::response(['ok' => true, 'data' => [['id' => 9, 'title' => ['rendered' => 'Judul &amp; Uji']]]]),
        ]);

        $halaman = Livewire::test(HalamanPengaturan::class)
            ->set('isian.api_cadangan', $relay)
            ->call('simpan')
            ->assertHasErrors('isian.api_cadangan');

        $this->assertSame('', app(Pengaturan::class)->ambil('api_cadangan'));

        $halaman->call('cekKoneksi', 'api_cadangan')
            ->assertSet('hasilCek.api_cadangan', [true, 'Tersambung. Berita terbaru: “Judul & Uji”.'])
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame($relay, app(Pengaturan::class)->semua()['api_cadangan']);
    }

    public function test_cek_koneksi_melaporkan_server_yang_gagal(): void
    {
        $this->actingAs(User::factory()->create());
        Http::fake(['*' => Http::response('Forbidden', 403)]);

        Livewire::test(HalamanPengaturan::class)
            ->set('isian.api_utama', 'https://diblokir.test/wp-json/wp/v2/posts')
            ->call('cekKoneksi', 'api_utama')
            ->assertSet('hasilCek.api_utama', [false, 'Tidak tersambung: Server menjawab HTTP 403.'])
            ->call('simpan')
            ->assertHasErrors('isian.api_utama');
    }

    public function test_menyembunyikan_berita_dari_layar(): void
    {
        $this->actingAs(User::factory()->create());
        $berita = Berita::factory()->create();

        Livewire::test(DaftarBerita::class)->call('alihTampil', $berita->id);

        $this->assertFalse($berita->fresh()->tampil);
        $this->getJson('/api/layar')->assertJsonCount(0, 'berita');
    }

    public function test_tombol_tarik_berita_sekarang(): void
    {
        $this->actingAs(User::factory()->create());
        Storage::fake('public');
        Http::fake([
            'berita.kendarikota.go.id/wp-json/*' => Http::response(json_decode(file_get_contents(base_path('tests/Fixtures/wp-posts.json')), true)),
            'berita.kendarikota.go.id/wp-content/*' => Http::response(str_repeat('JPEGDATA', 1024), 200, ['Content-Type' => 'image/jpeg']),
        ]);

        Livewire::test(Beranda::class)
            ->call('tarikSekarang')
            ->assertSet('hasilTarik.0', true)
            ->assertSee('Berhasil: 2 berita dari API utama, 2 baru.');

        $this->assertSame(2, Berita::query()->count());
    }

    public function test_tombol_muat_ulang_layar_mengirim_perintah_ke_layar(): void
    {
        $this->actingAs(User::factory()->create());
        $this->travelTo('2026-12-22 02:42:10');

        Livewire::test(Beranda::class)
            ->assertDontSee('Muat ulang terakhir diminta')
            ->call('muatUlangLayar')
            ->assertSee('Perintah terkirim pukul 10.42 WITA')
            ->assertSee('memuat ulang dalam 30 detik')
            ->assertSee('Muat ulang terakhir diminta');

        $this->getJson('/api/layar/versi')->assertJsonPath('muat_ulang', '2026-12-22T02:42:10.000000+00:00');
    }

    public function test_mengganti_kata_sandi(): void
    {
        $admin = User::factory()->create(['password' => 'sandi-lama-123']);
        $this->actingAs($admin);

        Livewire::test(GantiSandi::class)
            ->set('sandiLama', 'keliru')
            ->set('sandiBaru', 'sandi-baru-456')
            ->set('ulangiSandi', 'sandi-baru-456')
            ->call('simpan')
            ->assertHasErrors(['sandiLama' => 'current_password'])
            ->set('sandiLama', 'sandi-lama-123')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSet('berhasil', true);

        $this->assertTrue(Hash::check('sandi-baru-456', $admin->fresh()->password));
    }
}
