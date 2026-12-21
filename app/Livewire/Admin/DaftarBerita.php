<?php

namespace App\Livewire\Admin;

use App\Models\Berita;
use App\Support\Pengaturan;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Daftar berita hasil penarikan. Admin bisa menyembunyikan berita dari layar; penarikan berikutnya tidak
 * mengubah pilihan ini.
 */
#[Layout('layouts::admin')]
#[Title('Berita')]
class DaftarBerita extends Component
{
    public function alihTampil(int $id): void
    {
        $berita = Berita::query()->findOrFail($id);
        $berita->update(['tampil' => ! $berita->tampil]);
    }

    public function render(Pengaturan $pengaturan): View
    {
        $jumlahBerita = (int) $pengaturan->ambil('jumlah_berita');

        return view('livewire.admin.daftar-berita', [
            'daftar' => Berita::query()->orderByDesc('terbit_at')->orderByDesc('id')->get(),
            'idTayang' => Berita::query()->tayang()->limit($jumlahBerita)->pluck('id')->flip(),
            'jumlahBerita' => $jumlahBerita,
        ]);
    }
}
