<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BuatAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_tanpa_argumen_membuat_akun_admin_dengan_sandi_acak_yang_ditampilkan_sekali(): void
    {
        Artisan::call('admin:buat');
        $keluaran = Artisan::output();

        $this->assertSame(1, preg_match('/Nama pengguna: admin, kata sandi: (\S{16})$/m', $keluaran, $cocok));

        $admin = User::query()->where('username', 'admin')->sole();
        $this->assertSame('Administrator', $admin->name);
        $this->assertTrue(Hash::check($cocok[1], $admin->password));
    }

    /**
     * Simbol seperti < > dan \ muncul di sebagian sandi acak; yang tampil di terminal harus persis sandinya.
     */
    public function test_sandi_acak_memenuhi_syarat_dan_tampil_persis(): void
    {
        for ($percobaan = 0; $percobaan < 20; $percobaan++) {
            Artisan::call('admin:buat');
            $this->assertSame(1, preg_match('/kata sandi: (\S{16})$/m', Artisan::output(), $cocok));
            $sandi = $cocok[1];

            $this->assertMatchesRegularExpression('/\p{Lu}/u', $sandi);
            $this->assertMatchesRegularExpression('/\p{Ll}/u', $sandi);
            $this->assertMatchesRegularExpression('/[\p{S}\p{P}]/u', $sandi);
            $this->assertTrue(Hash::check($sandi, User::query()->where('username', 'admin')->value('password')));
        }
    }

    public function test_sandi_acak_berbeda_setiap_kali_dibuat(): void
    {
        Artisan::call('admin:buat');
        $pertama = User::query()->where('username', 'admin')->value('password');

        Artisan::call('admin:buat');
        $kedua = User::query()->where('username', 'admin')->value('password');

        $this->assertNotSame($pertama, $kedua);
        $this->assertSame(1, User::query()->count());
    }

    public function test_sandi_sendiri_dipakai_dan_tidak_ditampilkan(): void
    {
        $this->artisan('admin:buat', ['username' => 'operator', '--sandi' => 'Rahasia-Layar1'])
            ->doesntExpectOutputToContain('Rahasia-Layar1')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('Rahasia-Layar1', User::query()->where('username', 'operator')->value('password')));
    }

    public function test_mengganti_sandi_mencabut_sesi_ingat_saya(): void
    {
        $admin = User::factory()->create(['username' => 'admin', 'remember_token' => 'token-lama']);

        $this->artisan('admin:buat')->assertSuccessful();

        $this->assertNotSame('token-lama', $admin->fresh()->remember_token);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function sandiLemah(): array
    {
        return [
            'kurang dari 8 karakter' => ['Pen-dek', 'Kata sandi paling sedikit 8 karakter.'],
            'tanpa huruf kapital' => ['rahasia-layar', 'Kata sandi harus memuat huruf kapital dan huruf kecil.'],
            'tanpa huruf kecil' => ['RAHASIA-LAYAR', 'Kata sandi harus memuat huruf kapital dan huruf kecil.'],
            'tanpa simbol' => ['RahasiaLayar1', 'Kata sandi harus memuat paling sedikit satu simbol.'],
        ];
    }

    #[DataProvider('sandiLemah')]
    public function test_sandi_sendiri_yang_lemah_ditolak(string $sandi, string $pesan): void
    {
        $this->artisan('admin:buat', ['--sandi' => $sandi])
            ->expectsOutputToContain($pesan)
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['username' => 'admin']);
    }
}
