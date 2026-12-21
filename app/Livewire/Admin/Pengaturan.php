<?php

namespace App\Livewire\Admin;

use App\Support\Pengaturan as PengaturanLayar;
use App\Support\SinkronBerita;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

/**
 * Pengaturan pemutaran, penarikan, dan susunan panel layar. Disimpan di tabel `pengaturan` (bukan .env);
 * layar mengambil perubahan dalam 30 detik tanpa dimuat ulang.
 *
 * Alamat API baru hanya tersimpan setelah lulus "Cek koneksi", supaya salah ketik tidak menghentikan penarikan.
 */
#[Layout('layouts::admin')]
#[Title('Pengaturan')]
class Pengaturan extends Component
{
    private const KUNCI_API = ['api_utama', 'api_cadangan'];

    /** @var array<string, int|bool|string|null> */
    public array $isian = [];

    /**
     * Alamat API yang lulus "Cek koneksi" selama halaman ini terbuka.
     *
     * @var list<string>
     */
    #[Locked]
    public array $apiTercek = [];

    /**
     * Hasil "Cek koneksi" per kunci API: [berhasil, pesan].
     *
     * @var array<string, array{0: bool, 1: string}>
     */
    #[Locked]
    public array $hasilCek = [];

    #[Locked]
    public ?string $disimpanPada = null;

    public function mount(PengaturanLayar $pengaturan): void
    {
        $this->isian = $pengaturan->semua();
    }

    public function updatedIsian(mixed $nilai, string $kunci): void
    {
        unset($this->hasilCek[$kunci]);
        $this->disimpanPada = null;
    }

    public function cekKoneksi(string $kunci): void
    {
        abort_unless(in_array($kunci, self::KUNCI_API, true), 404);

        $this->validate(
            ["isian.{$kunci}" => ['required', 'url:http,https', 'max:500']],
            PengaturanLayar::pesanValidasi(),
            $this->namaIsian(),
        );

        $alamat = trim((string) $this->isian[$kunci]);

        try {
            $pertama = SinkronBerita::minta($alamat)[0] ?? null;

            if (! is_array($pertama) || ! isset($pertama['id'], $pertama['title'])) {
                throw new RuntimeException('Jawaban server tidak berisi berita');
            }

            $judul = html_entity_decode(strip_tags((string) ($pertama['title']['rendered'] ?? $pertama['title'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $this->apiTercek[] = $alamat;
            $this->hasilCek[$kunci] = [true, 'Tersambung. Berita terbaru: “'.Str::limit($judul, 90).'”.'];
        } catch (RuntimeException $galat) {
            $this->hasilCek[$kunci] = [false, 'Tidak tersambung: '.$galat->getMessage().'.'];
        }
    }

    public function simpan(PengaturanLayar $pengaturan): void
    {
        $data = $this->validate($this->aturan(), PengaturanLayar::pesanValidasi(), $this->namaIsian())['isian'];
        $lama = $pengaturan->semua();

        foreach (self::KUNCI_API as $kunci) {
            $baru = trim((string) ($data[$kunci] ?? ''));

            if ($baru !== '' && $baru !== $lama[$kunci] && ! in_array($baru, $this->apiTercek, true)) {
                $this->addError("isian.{$kunci}", 'Alamat ini belum dicek. Tekan "Cek koneksi"; alamat baru hanya tersimpan bila tersambung.');
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $pengaturan->simpan($data);
        $this->isian = $pengaturan->semua();
        $this->disimpanPada = now()->timezone('Asia/Makassar')->format('H.i');
    }

    public function render(): View
    {
        return view('livewire.admin.pengaturan', [
            'label' => PengaturanLayar::LABEL,
        ]);
    }

    /**
     * Aturan dari App\Support\Pengaturan, diberi awalan `isian.` sesuai nama properti form.
     *
     * @return array<string, list<string>>
     */
    private function aturan(): array
    {
        return collect(PengaturanLayar::aturan())
            ->mapWithKeys(fn (array $aturan, string $kunci): array => [
                "isian.{$kunci}" => array_map(
                    fn (string $satu): string => preg_replace('/^(gte|lte|gt|lt):(\w+)$/', '$1:isian.$2', $satu),
                    $aturan,
                ),
            ])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function namaIsian(): array
    {
        return collect(PengaturanLayar::LABEL)
            ->mapWithKeys(fn (string $label, string $kunci): array => ["isian.{$kunci}" => $label])
            ->all();
    }
}
