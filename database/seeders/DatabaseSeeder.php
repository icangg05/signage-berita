<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Akun admin dengan kata sandi acak yang hanya tampil sekali, sama seperti `php artisan admin:buat`.
        $this->command?->call('admin:buat', ['username' => 'admin']);
    }
}
