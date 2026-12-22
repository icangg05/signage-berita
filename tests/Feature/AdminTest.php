<?php

namespace Tests\Feature;

use App\Livewire\Admin\Beranda;
use App\Livewire\Admin\DaftarBerita;
use App\Livewire\Admin\GantiSandi;
use App\Livewire\Admin\Masuk;
use App\Livewire\Admin\Pengaturan as HalamanPengaturan;
use App\Livewire\Admin\StatusVideoWall;
use App\Models\Berita;
use App\Models\User;
use App\Support\Pengaturan;
use App\Support\StatusLayar;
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

    public function test_kata_sandi_salah_memberi_tahu_sisa_percobaan(): void
    {
        User::factory()->create(['username' => 'kominfo', 'password' => 'rahasia-panjang']);

        $halaman = Livewire::test(Masuk::class)->set('username', 'kominfo')->set('password', 'salah')->call('masuk');

        $this->assertSame(
            'Nama pengguna atau kata sandi salah. Sisa 2 percobaan sebelum dikunci 60 detik.',
            $halaman->errors()->first('username'),
        );
    }

    public function test_tiga_kali_salah_mengunci_masuk_selama_enam_puluh_detik_penuh(): void
    {
        $this->travelTo('2026-12-22 02:00:00');
        $admin = User::factory()->create(['username' => 'kominfo', 'password' => 'rahasia-panjang']);
        $halaman = Livewire::test(Masuk::class)->set('username', 'kominfo');

        // Percobaan salah tersebar: kunci tetap 60 detik dihitung dari percobaan ketiga, bukan dari yang pertama.
        $halaman->set('password', 'salah')->call('masuk');
        $this->travel(40)->seconds();
        $halaman->set('password', 'salah')->call('masuk');
        $halaman->set('password', 'salah')->call('masuk')
            ->assertSee('Coba lagi dalam 60 detik');

        $this->travel(59)->seconds();
        $halaman->set('password', 'rahasia-panjang')->call('masuk');
        $this->assertGuest();
        $this->assertSame('Terlalu banyak percobaan salah. Coba lagi dalam 1 detik.', $halaman->errors()->first('username'));

        $this->travel(2)->seconds();
        $halaman->set('password', 'rahasia-panjang')->call('masuk')->assertHasNoErrors();
        $this->assertAuthenticatedAs($admin);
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
            ->set('bagian', 'penarikan')
            ->assertSeeHtml('<option value="60"')
            ->set('isian.interval_sinkron_menit', '10')
            ->call('simpan')
            ->assertHasErrors(['isian.interval_sinkron_menit' => 'in'])
            ->set('isian.interval_sinkron_menit', '30')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame(30, app(Pengaturan::class)->ambil('interval_sinkron_menit'));
    }

    public function test_pengaturan_dibagi_menjadi_menu(): void
    {
        $this->actingAs(User::factory()->create());

        $halaman = Livewire::test(HalamanPengaturan::class)
            ->assertSet('bagian', 'pemutaran')
            ->assertSee(['Pemutaran', 'Penarikan berita', 'Layar', 'Jumlah berita'])
            ->assertDontSee('Jumlah kolom panel')
            ->set('bagian', 'layar')
            ->assertSee('Jumlah kolom panel')
            ->assertDontSee('Kecepatan baca');

        $halaman->set('bagian', 'tidak-ada')->assertSet('bagian', 'pemutaran');
        Livewire::withQueryParams(['menu' => 'tidak-ada'])->test(HalamanPengaturan::class)->assertSet('bagian', 'pemutaran');
        Livewire::withQueryParams(['menu' => 'penarikan'])->test(HalamanPengaturan::class)->assertSee('Alamat API utama');
    }

    public function test_reset_mengisi_satu_menu_dengan_nilai_bawaan_tanpa_langsung_menyimpan(): void
    {
        $this->actingAs(User::factory()->create());
        app(Pengaturan::class)->simpan(['jumlah_berita' => 5, 'durasi_sampul_detik' => 12, 'panel_kolom' => 3]);

        $halaman = Livewire::test(HalamanPengaturan::class)
            ->call('aturUlang', 'pemutaran')
            ->assertSet('isian.jumlah_berita', 10)
            ->assertSet('isian.durasi_sampul_detik', 8)
            ->assertSet('isian.panel_kolom', 3)
            ->assertSee('Menu Pemutaran kembali ke nilai bawaan');

        $this->assertSame(5, app(Pengaturan::class)->semua()['jumlah_berita']);

        $halaman->call('simpan')->assertHasNoErrors()->assertSet('direset', null);

        $tersimpan = Livewire::test(HalamanPengaturan::class)->get('isian');
        $this->assertSame(10, $tersimpan['jumlah_berita']);
        $this->assertSame(8, $tersimpan['durasi_sampul_detik']);
        $this->assertSame(3, $tersimpan['panel_kolom']);
    }

    public function test_reset_penarikan_memakai_api_bawaan_tanpa_cek_koneksi(): void
    {
        $this->actingAs(User::factory()->create());
        app(Pengaturan::class)->simpan(['api_utama' => 'https://relay.test/berita', 'interval_sinkron_menit' => 60]);

        Livewire::test(HalamanPengaturan::class)
            ->call('aturUlang', 'penarikan')
            ->assertSet('bagian', 'penarikan')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame(Pengaturan::API_BAWAAN, app(Pengaturan::class)->semua()['api_utama']);
        $this->assertSame(15, app(Pengaturan::class)->semua()['interval_sinkron_menit']);
    }

    public function test_reset_menu_yang_tidak_dikenal_ditolak(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(HalamanPengaturan::class)->call('aturUlang', 'tidak-ada')->assertStatus(404);
    }

    public function test_simpan_yang_gagal_membuka_menu_berisi_isian_salah(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(HalamanPengaturan::class)
            ->set('bagian', 'layar')
            ->set('isian.jumlah_berita', 0)
            ->call('simpan')
            ->assertHasErrors(['isian.jumlah_berita' => 'min'])
            ->assertSet('bagian', 'pemutaran')
            ->assertSee('ada isian yang salah');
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

    public function test_beranda_memuat_kartu_video_wall_yang_dipoll_sendiri(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.beranda'))->assertOk()->assertSeeLivewire(StatusVideoWall::class);

        Livewire::test(StatusVideoWall::class)->assertSeeHtml('wire:poll.5s');
    }

    public function test_kartu_video_wall_menampilkan_koneksi_layar(): void
    {
        $this->actingAs(User::factory()->create());
        $this->travelTo('2026-12-22 02:42:10');

        Livewire::test(StatusVideoWall::class)->assertSee('Belum pernah terhubung');

        app(StatusLayar::class)->catat('192.168.1.20');

        $kartu = Livewire::test(StatusVideoWall::class)
            ->assertSee('Terhubung')
            ->assertSee('1 layar')
            ->assertSee('Dari alamat 192.168.1.20.')
            ->assertDontSee('yang lalu')
            ->assertDontSee('Terputus');

        $this->travel(2)->minutes();

        $kartu->call('$refresh')
            ->assertSee('Terputus')
            ->assertSee('10.42 WITA')
            ->assertDontSee('layar</span>', false)
            ->assertSee('Terakhir terhubung dari alamat 192.168.1.20.')
            ->assertDontSee('yang lalu');
    }

    public function test_kartu_video_wall_menulis_dua_alamat_dan_sisanya_di_popover(): void
    {
        $this->actingAs(User::factory()->create());
        $statusLayar = app(StatusLayar::class);

        $statusLayar->catat('192.168.1.20');
        $statusLayar->catat('192.168.1.9');

        Livewire::test(StatusVideoWall::class)
            ->assertSee('2 layar')
            ->assertSee('Dari alamat 192.168.1.9, 192.168.1.20.')
            ->assertDontSee('lainnya')
            ->assertDontSeeHtml('popover');

        $statusLayar->catat('192.168.1.31');
        $statusLayar->catat('192.168.1.10');

        Livewire::test(StatusVideoWall::class)
            ->assertSee('4 layar')
            ->assertSee('Dari alamat 192.168.1.9, 192.168.1.10, dan')
            ->assertSee('2 lainnya</button>.', false)
            ->assertSeeHtml('popovertarget="alamat-layar"')
            ->assertSeeInOrder(['Semua layar terhubung (4)', '192.168.1.9', '192.168.1.10', '192.168.1.20', '192.168.1.31']);
    }

    public function test_tombol_muat_ulang_layar_mengirim_perintah_ke_layar(): void
    {
        $this->actingAs(User::factory()->create());
        $this->travelTo('2026-12-22 02:42:10');

        Livewire::test(Beranda::class)
            ->assertDontSee('Muat ulang terakhir diminta')
            ->call('muatUlangLayar')
            ->assertSet('hasilMuatUlang.0', true)
            ->assertSee('Perintah terkirim pukul 10.42.10 WITA')
            ->assertSee('memuat ulang dalam 5 detik')
            ->assertSee('Muat ulang terakhir diminta')
            ->assertSee('10.42.10 WITA');

        $this->getJson('/api/layar/perintah')->assertJsonPath('muat_ulang', '2026-12-22T02:42:10.000000+00:00');
    }

    public function test_muat_ulang_layar_berjeda_sepuluh_detik(): void
    {
        $this->actingAs(User::factory()->create());
        $this->travelTo('2026-12-22 02:42:10');
        $halaman = Livewire::test(Beranda::class)->call('muatUlangLayar');

        $this->travel(6)->seconds();
        $halaman->call('muatUlangLayar')
            ->assertSet('hasilMuatUlang.0', false)
            ->assertSee('Tunggu 4 detik lagi')
            ->assertSee('Muat ulang lagi dalam');
        $this->getJson('/api/layar/perintah')->assertJsonPath('muat_ulang', '2026-12-22T02:42:10.000000+00:00');

        $this->travel(4)->seconds();
        $halaman->call('muatUlangLayar')->assertSet('hasilMuatUlang.0', true);
        $this->getJson('/api/layar/perintah')->assertJsonPath('muat_ulang', '2026-12-22T02:42:20.000000+00:00');
    }

    public function test_tarik_berita_sekarang_berjeda_satu_menit_walau_halaman_dibuka_ulang(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());
        $this->travelTo('2026-12-22 02:42:10');
        Http::fake(['berita.kendarikota.go.id/*' => Http::response([])]);

        $tombolNonaktif = '/<button[^>]*wire:click="tarikSekarang"[^>]*\sdisabled/';

        Livewire::test(Beranda::class)->call('tarikSekarang')->assertViewHas('jedaTarik', 60);
        Http::assertSentCount(1);

        // Halaman dibuka ulang 20 detik kemudian: tombol tetap nonaktif, dan aksinya tetap ditolak server.
        $this->travel(20)->seconds();
        $this->assertMatchesRegularExpression($tombolNonaktif, $this->get(route('admin.beranda'))->getContent());
        Livewire::test(Beranda::class)
            ->assertViewHas('jedaTarik', 40)
            ->call('tarikSekarang')
            ->assertSet('hasilTarik.0', false)
            ->assertSee('Tunggu 40 detik lagi');
        Http::assertSentCount(1);

        $this->travel(41)->seconds();
        $halaman = Livewire::test(Beranda::class)->assertViewHas('jedaTarik', 0);
        $this->assertDoesNotMatchRegularExpression($tombolNonaktif, $halaman->html());
        $halaman->call('tarikSekarang');
        Http::assertSentCount(2);
    }

    public function test_beranda_menyediakan_rekam_video_pratinjau(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.beranda'))
            ->assertOk()
            ->assertSee('x-data="rekamPratinjau"', false)
            ->assertSee('id="bingkai-pratinjau"', false)
            ->assertSee('Rekam video 20 detik')
            ->assertSee('x-model.number="durasi"', false)
            ->assertSee('<option value="20">20 detik</option>', false)
            ->assertSee('<option value="60">60 detik</option>', false);
    }

    public function test_mengganti_kata_sandi(): void
    {
        $admin = User::factory()->create(['password' => 'sandi-lama-123']);
        $this->actingAs($admin);

        Livewire::test(GantiSandi::class)
            ->set('sandiLama', 'keliru')
            ->set('sandiBaru', 'Sandi-Baru-456')
            ->set('ulangiSandi', 'Sandi-Baru-456')
            ->call('simpan')
            ->assertHasErrors(['sandiLama' => 'current_password'])
            ->set('sandiLama', 'sandi-lama-123')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSet('berhasil', true);

        $this->assertTrue(Hash::check('Sandi-Baru-456', $admin->fresh()->password));
    }

    public function test_sesi_lama_keluar_setelah_kata_sandi_diganti(): void
    {
        $admin = User::factory()->create(['username' => 'admin', 'password' => 'Sandi-Lama-1']);

        // Request pertama menyimpan sidik kata sandi lama di sesi.
        $this->actingAs($admin)->get(route('admin.beranda'))->assertOk();

        $this->artisan('admin:buat', ['--sandi' => 'Sandi-Baru-2'])->assertSuccessful();
        $admin->refresh();

        $this->get(route('admin.beranda'))->assertRedirect(route('admin.masuk'));
        $this->assertGuest();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function sandiBaruLemah(): array
    {
        return [
            'kurang dari 8 karakter' => ['Sandi-1', 'Kata sandi baru paling sedikit 8 karakter.'],
            'tanpa huruf kapital' => ['sandi-baru-456', 'Kata sandi baru harus memuat huruf kapital dan huruf kecil.'],
            'tanpa huruf kecil' => ['SANDI-BARU-456', 'Kata sandi baru harus memuat huruf kapital dan huruf kecil.'],
            'tanpa simbol' => ['SandiBaru456', 'Kata sandi baru harus memuat paling sedikit satu simbol.'],
        ];
    }

    #[DataProvider('sandiBaruLemah')]
    public function test_kata_sandi_baru_wajib_memenuhi_syarat_keamanan(string $sandiBaru, string $pesan): void
    {
        $admin = User::factory()->create(['password' => 'sandi-lama-123']);
        $this->actingAs($admin);

        Livewire::test(GantiSandi::class)
            ->set('sandiLama', 'sandi-lama-123')
            ->set('sandiBaru', $sandiBaru)
            ->set('ulangiSandi', $sandiBaru)
            ->call('simpan')
            ->assertHasErrors(['sandiBaru' => $pesan])
            ->assertSet('berhasil', false);

        $this->assertTrue(Hash::check('sandi-lama-123', $admin->fresh()->password));
    }
}
