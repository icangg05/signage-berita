<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat setiap penarikan berita, ditampilkan di beranda admin.
     */
    public function up(): void
    {
        Schema::create('sinkron_log', function (Blueprint $table) {
            $table->id();
            $table->timestamp('mulai_at');
            $table->timestamp('selesai_at')->nullable();
            $table->string('status', 20)->index();
            $table->string('sumber', 20)->nullable();
            $table->unsignedInteger('jumlah_baru')->default(0);
            $table->unsignedInteger('jumlah_total')->default(0);
            $table->text('pesan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sinkron_log');
    }
};
