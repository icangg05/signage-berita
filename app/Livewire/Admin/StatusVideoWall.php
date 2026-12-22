<?php

namespace App\Livewire\Admin;

use App\Support\StatusLayar;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Kartu "Video wall" di Beranda: apakah layar sedang menghubungi server. Di-poll sendiri tiap 5 detik (Beranda
 * hanya tiap 30 detik); render-nya hanya membaca StatusLayar dari cache, jadi ringan.
 */
class StatusVideoWall extends Component
{
    /**
     * Alamat layar yang ditulis langsung di kartu; sisanya dibuka lewat popover.
     */
    public const ALAMAT_DI_KARTU = 2;

    public function render(StatusLayar $statusLayar): View
    {
        $layar = $statusLayar->daftar();

        // Urut alamat, bukan urut lapor terakhir: alamat di kartu tidak bertukar tempat setiap kali poll.
        $alamatAktif = collect($layar)
            ->where('terhubung', true)
            ->pluck('ip')
            ->sort(SORT_NATURAL)
            ->values();

        return view('livewire.admin.status-video-wall', [
            'alamatAktif' => $alamatAktif,
            'alamatDiKartu' => $alamatAktif->take(self::ALAMAT_DI_KARTU),
            'alamatLainnya' => max(0, $alamatAktif->count() - self::ALAMAT_DI_KARTU),
            'layarTerakhir' => $layar[0] ?? null,
        ]);
    }
}
