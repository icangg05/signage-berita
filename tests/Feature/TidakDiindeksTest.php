<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Situs ini hanya untuk Command Center: setiap halaman HTML meminta mesin pencari tidak mengindeks dan tidak
 * mengikuti tautannya. Header X-Robots-Tag untuk semua berkas dipasang di public/.htaccess.
 */
class TidakDiindeksTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, bool, int}>
     */
    public static function halaman(): array
    {
        return [
            'layar' => ['/', false, 200],
            'masuk admin' => ['/admin/masuk', false, 200],
            'beranda admin' => ['/admin', true, 200],
            'halaman galat' => ['/tidak-ada', false, 404],
        ];
    }

    #[DataProvider('halaman')]
    public function test_halaman_meminta_tidak_diindeks(string $alamat, bool $perluMasuk, int $status): void
    {
        $this->withoutVite();

        if ($perluMasuk) {
            $this->actingAs(User::factory()->create());
        }

        $this->get($alamat)
            ->assertStatus($status)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_robots_txt_tidak_memblokir_perayapan_agar_noindex_terbaca(): void
    {
        $isi = file_get_contents(public_path('robots.txt'));

        $this->assertStringContainsString("User-agent: *\nDisallow:\n", $isi);
        $this->assertStringContainsString('Header always set X-Robots-Tag "noindex, nofollow"', file_get_contents(public_path('.htaccess')));
    }
}
