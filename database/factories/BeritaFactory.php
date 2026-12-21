<?php

namespace Database\Factories;

use App\Models\Berita;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Berita>
 */
class BeritaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $isi = '<p>'.implode('</p><p>', fake()->paragraphs(4)).'</p>';

        return [
            'id' => fake()->unique()->numberBetween(1000, 999999),
            'judul' => fake()->sentence(10),
            'kategori' => 'Berita',
            'penulis' => 'Kominfo',
            'tautan' => fake()->url(),
            'terbit_at' => fake()->dateTimeBetween('-7 days'),
            'diubah_at' => null,
            'isi_html' => $isi,
            'jumlah_kata' => str_word_count(strip_tags($isi)),
            'sampul_url' => 'https://berita.kendarikota.go.id/wp-content/uploads/2026/12/sampul-1638x2048.jpeg',
            'sampul_lokal' => null,
            'foto' => [
                ['url' => 'https://berita.kendarikota.go.id/wp-content/uploads/2026/12/foto-1536x1024.jpeg', 'lokal' => null],
            ],
            'tampil' => true,
        ];
    }

    /**
     * Berita yang disembunyikan operator dari layar.
     */
    public function tersembunyi(): static
    {
        return $this->state(fn (array $attributes): array => ['tampil' => false]);
    }
}
