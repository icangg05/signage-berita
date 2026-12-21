<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Salinan lokal berita dari API portal berita. `id` adalah id WordPress, jadi tidak bertambah otomatis.
     */
    public function up(): void
    {
        Schema::create('berita', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('judul', 500);
            $table->string('kategori')->default('Berita');
            $table->string('penulis')->nullable();
            $table->string('tautan', 1000)->nullable();
            $table->timestamp('terbit_at')->index();
            $table->timestamp('diubah_at')->nullable();
            $table->longText('isi_html');
            $table->unsignedInteger('jumlah_kata')->default(0);
            $table->string('sampul_url', 1000)->nullable();
            $table->string('sampul_lokal')->nullable();
            $table->json('foto');
            $table->boolean('tampil')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('berita');
    }
};
