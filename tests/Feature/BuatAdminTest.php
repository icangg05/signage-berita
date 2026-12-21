<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BuatAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_tanpa_argumen_membuat_akun_admin_dengan_sandi_acak_yang_ditampilkan_sekali(): void
    {
        Artisan::call('admin:buat');
        $keluaran = Artisan::output();

        $this->assertSame(1, preg_match('/Nama pengguna: admin, kata sandi: ([A-Za-z0-9]{16})\b/', $keluaran, $cocok));

        $admin = User::query()->where('username', 'admin')->sole();
        $this->assertSame('Administrator', $admin->name);
        $this->assertTrue(Hash::check($cocok[1], $admin->password));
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
        $this->artisan('admin:buat', ['username' => 'operator', '--sandi' => 'rahasia-layar'])
            ->doesntExpectOutputToContain('rahasia-layar')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('rahasia-layar', User::query()->where('username', 'operator')->value('password')));
    }

    public function test_mengganti_sandi_mencabut_sesi_ingat_saya(): void
    {
        $admin = User::factory()->create(['username' => 'admin', 'remember_token' => 'token-lama']);

        $this->artisan('admin:buat')->assertSuccessful();

        $this->assertNotSame('token-lama', $admin->fresh()->remember_token);
    }

    public function test_sandi_terlalu_pendek_ditolak(): void
    {
        $this->artisan('admin:buat', ['--sandi' => 'pendek'])->assertFailed();

        $this->assertDatabaseMissing('users', ['username' => 'admin']);
    }
}
