<?php

namespace App\Livewire\Admin;

use App\Support\Pengaturan as PengaturanLayar;
use App\Support\SinkronBerita;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

/**
 * Pengaturan pemutaran, penarikan, dan susunan panel layar, dibagi menjadi menu (PengaturanLayar::KELOMPOK).
 * Disimpan di tabel `pengaturan` (bukan .env); layar mengambil perubahan dalam 30 detik tanpa dimuat ulang.
 * "Simpan pengaturan" menyimpan isian semua menu sekaligus.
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

    /** Menu yang sedang dibuka: salah satu kunci PengaturanLayar::KELOMPOK. */
    #[Url(as: 'menu', except: 'pemutaran')]
    public string $bagian = 'pemutaran';

    /** Menu yang baru dikembalikan ke bawaan dan belum disimpan. */
    #[Locked]
    public ?string $direset = null;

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
        $this->rapikanBagian();
    }

    public function updatedBagian(): void
    {
        $this->rapikanBagian();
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

    /**
     * Mengisi isian satu menu dengan nilai bawaan. Belum tersimpan sampai "Simpan pengaturan" ditekan.
     */
    public function aturUlang(string $bagian): void
    {
        abort_unless(array_key_exists($bagian, PengaturanLayar::KELOMPOK), 404);

        foreach (PengaturanLayar::KELOMPOK[$bagian] as $kunci) {
            $this->isian[$kunci] = PengaturanLayar::BAWAAN[$kunci];
            unset($this->hasilCek[$kunci]);
            $this->resetErrorBag("isian.{$kunci}");
        }

        // Alamat API bawaan adalah portal berita resmi, jadi boleh disimpan tanpa "Cek koneksi".
        if (in_array('api_utama', PengaturanLayar::KELOMPOK[$bagian], true)) {
            $this->apiTercek[] = PengaturanLayar::API_BAWAAN;
        }

        $this->bagian = $bagian;
        $this->direset = $bagian;
        $this->disimpanPada = null;
    }

    public function simpan(PengaturanLayar $pengaturan): void
    {
        try {
            $data = $this->validate($this->aturan(), PengaturanLayar::pesanValidasi(), $this->namaIsian())['isian'];
        } catch (ValidationException $galat) {
            $this->bukaBagianBergalat(array_keys($galat->errors()));

            throw $galat;
        }

        $lama = $pengaturan->semua();

        foreach (self::KUNCI_API as $kunci) {
            $baru = trim((string) ($data[$kunci] ?? ''));

            if ($baru !== '' && $baru !== $lama[$kunci] && ! in_array($baru, $this->apiTercek, true)) {
                $this->addError("isian.{$kunci}", 'Alamat ini belum dicek. Tekan "Cek koneksi"; alamat baru hanya tersimpan bila tersambung.');
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            $this->bukaBagianBergalat($this->getErrorBag()->keys());

            return;
        }

        $pengaturan->simpan($data);
        $this->isian = $pengaturan->semua();
        $this->direset = null;
        $this->disimpanPada = now()->timezone('Asia/Makassar')->format('H.i');
    }

    public function render(): View
    {
        return view('livewire.admin.pengaturan', [
            'label' => PengaturanLayar::LABEL,
        ]);
    }

    /**
     * Menu yang tidak dikenal (misalnya dari alamat yang disunting) kembali ke menu pertama.
     */
    private function rapikanBagian(): void
    {
        if (! array_key_exists($this->bagian, PengaturanLayar::KELOMPOK)) {
            $this->bagian = array_key_first(PengaturanLayar::KELOMPOK);
        }
    }

    /**
     * Bila menu yang terbuka tidak punya isian yang salah, buka menu pertama yang punya, supaya pesan galatnya
     * terlihat.
     *
     * @param  list<string>  $kunciGalat  nama isian bergalat, misalnya `isian.jumlah_berita`
     */
    private function bukaBagianBergalat(array $kunciGalat): void
    {
        $bergalat = array_keys(array_filter(
            PengaturanLayar::KELOMPOK,
            fn (array $kunci): bool => array_intersect(
                array_map(fn (string $satu): string => "isian.{$satu}", $kunci),
                $kunciGalat,
            ) !== [],
        ));

        if ($bergalat !== [] && ! in_array($this->bagian, $bergalat, true)) {
            $this->bagian = $bergalat[0];
        }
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
