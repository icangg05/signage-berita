<?php

namespace App\Support;

use App\Models\Berita;
use App\Models\SinkronLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Menarik berita terbaru dari API portal berita (format REST WordPress) ke tabel `berita`, lalu menyalin
 * sampul dan foto semua berita tersimpan ke storage lokal, supaya layar tetap utuh saat internet putus.
 *
 * Bila API utama gagal, API cadangan dicoba (relay yang membungkus daftar berita di `data`). Bila keduanya
 * gagal, data lama tidak disentuh; layar terus memutar salinan terakhir.
 */
class SinkronBerita
{
    private const AGEN = 'SignageBeritaKendari/1.0';

    private const KUNCI_KUNCIAN = 'sinkron-berita';

    private const LOG_DISIMPAN = 200;

    private const KONKURENSI_UNDUH = 6;

    /** Respons gambar lebih kecil dari ini dianggap rusak atau halaman galat. */
    private const UKURAN_GAMBAR_MIN = 2048;

    public function __construct(private Pengaturan $pengaturan) {}

    /**
     * Menjalankan satu kali penarikan. Mengembalikan null bila penarikan lain sedang berjalan.
     */
    public function jalankan(): ?SinkronLog
    {
        $kuncian = Cache::lock(self::KUNCI_KUNCIAN, 600);

        if (! $kuncian->get()) {
            return null;
        }

        try {
            return $this->tarik();
        } finally {
            $kuncian->release();
        }
    }

    /**
     * Meminta daftar berita dari satu alamat API. Dipakai juga oleh "Cek koneksi" di admin.
     *
     * @return list<array<string, mixed>>
     *
     * @throws RuntimeException bila alamat tidak menjawab dengan daftar berita
     */
    public static function minta(string $alamat, int $perHalaman = 1): array
    {
        $url = $alamat.(str_contains($alamat, '?') ? '&' : '?').http_build_query([
            'per_page' => $perHalaman,
            '_embed' => 1,
        ]);

        try {
            $respons = Http::acceptJson()
                ->withUserAgent(self::AGEN)
                ->connectTimeout(10)
                ->timeout(30)
                ->retry(
                    [700, 2000],
                    when: fn (Throwable $galat): bool => $galat instanceof ConnectionException
                        || ($galat instanceof RequestException && in_array($galat->response->status(), [429, 502, 503, 504], true)),
                    throw: false,
                )
                ->get($url);
        } catch (ConnectionException $galat) {
            throw new RuntimeException('Tidak bisa terhubung ('.Str::limit($galat->getMessage(), 160).')', previous: $galat);
        }

        if ($respons->failed()) {
            throw new RuntimeException("Server menjawab HTTP {$respons->status()}");
        }

        $isi = $respons->json();

        if (is_array($isi) && array_is_list($isi)) {
            return $isi;
        }

        if (is_array($isi) && is_array($isi['data'] ?? null) && array_is_list($isi['data'])) {
            return $isi['data'];
        }

        throw new RuntimeException('Jawaban server bukan daftar berita');
    }

    private function tarik(): SinkronLog
    {
        $this->tandaiYangTerhenti();

        $log = SinkronLog::create(['mulai_at' => now(), 'status' => SinkronLog::BERJALAN]);

        try {
            ['berita' => $mentah, 'sumber' => $sumber] = $this->ambilDariApi();

            $daftar = $this->normalisasi($mentah);

            if ($daftar === []) {
                throw new RuntimeException('API menjawab, tetapi tidak ada berita yang bisa dipakai.');
            }

            $jumlahBaru = $this->simpan($daftar);
            $gagalUnduh = $this->salinGambar();

            $log->update([
                'status' => SinkronLog::BERHASIL,
                'sumber' => $sumber,
                'jumlah_baru' => $jumlahBaru,
                'jumlah_total' => count($daftar),
                'pesan' => $gagalUnduh > 0
                    ? "{$gagalUnduh} gambar belum tersalin ke server; sementara dimuat langsung dari sumber."
                    : null,
                'selesai_at' => now(),
            ]);
        } catch (Throwable $galat) {
            Log::warning('Sinkron berita gagal: '.$galat->getMessage());

            $log->update([
                'status' => SinkronLog::GAGAL,
                'pesan' => Str::limit($galat->getMessage(), 1000),
                'selesai_at' => now(),
            ]);
        }

        $this->rapikanLog();

        return $log->refresh();
    }

    /**
     * @return array{berita: list<array<string, mixed>>, sumber: string}
     */
    private function ambilDariApi(): array
    {
        $perHalaman = min($this->pengaturan->ambil('jumlah_berita') + 10, 50);
        $galat = [];

        foreach (['utama' => 'api_utama', 'cadangan' => 'api_cadangan'] as $sumber => $kunci) {
            $alamat = (string) $this->pengaturan->ambil($kunci);

            if ($alamat === '') {
                continue;
            }

            try {
                return ['berita' => self::minta($alamat, $perHalaman), 'sumber' => $sumber];
            } catch (Throwable $e) {
                $galat[] = 'API '.$sumber.': '.$e->getMessage();
            }
        }

        throw new RuntimeException($galat === [] ? 'Alamat API belum diisi.' : implode('. ', $galat).'.');
    }

    /**
     * Mengubah berita mentah WordPress menjadi baris tabel `berita`. Berita tanpa id atau judul dilewati.
     *
     * @param  list<mixed>  $mentah
     * @return list<array<string, mixed>>
     */
    private function normalisasi(array $mentah): array
    {
        $hasil = [];

        foreach ($mentah as $post) {
            if (! is_array($post) || ! is_int($post['id'] ?? null)) {
                continue;
            }

            $judul = IsiBerita::teks(data_get($post, 'title.rendered'));

            if ($judul === '') {
                continue;
            }

            $kontenAsli = (string) data_get($post, 'content.rendered', '');
            $isi = IsiBerita::bersihkan($kontenAsli);
            $media = data_get($post, '_embedded.wp:featuredmedia.0');

            $hasil[$post['id']] = [
                'id' => $post['id'],
                'judul' => Str::limit($judul, 490, '…'),
                'kategori' => $this->kategori($post),
                'penulis' => IsiBerita::teks(data_get($post, '_embedded.author.0.name')) ?: null,
                'tautan' => data_get($post, 'link'),
                'terbit_at' => $this->waktu($post, 'date') ?? now(),
                'diubah_at' => $this->waktu($post, 'modified'),
                'isi_html' => $isi,
                'jumlah_kata' => IsiBerita::jumlahKata($isi),
                'sampul_url' => IsiBerita::sampul(is_array($media) ? $media : null)
                    ?? (data_get($post, 'better_featured_image.source_url') ?: null),
                'foto' => IsiBerita::foto($kontenAsli),
            ];
        }

        return array_values($hasil);
    }

    /**
     * @param  array<string, mixed>  $post
     */
    private function kategori(array $post): string
    {
        $kategori = collect(data_get($post, '_embedded.wp:term', []))
            ->flatten(1)
            ->first(fn (mixed $istilah): bool => is_array($istilah)
                && ($istilah['taxonomy'] ?? null) === 'category'
                && filled($istilah['name'] ?? null)
                && strcasecmp((string) $istilah['name'], 'Uncategorized') !== 0);

        return $kategori ? IsiBerita::teks($kategori['name']) : 'Berita';
    }

    /**
     * Waktu dari kolom `{kolom}_gmt` (UTC); bila tidak ada, kolom lokal yang dianggap WITA.
     *
     * @param  array<string, mixed>  $post
     */
    private function waktu(array $post, string $kolom): ?Carbon
    {
        try {
            if (filled($post["{$kolom}_gmt"] ?? null)) {
                return Carbon::parse($post["{$kolom}_gmt"], 'UTC');
            }

            if (filled($post[$kolom] ?? null)) {
                return Carbon::parse($post[$kolom], 'Asia/Makassar')->utc();
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Upsert berita tanpa menyentuh sakelar `tampil`, lalu membuang berita (dan gambarnya) yang sudah
     * keluar dari daftar terbaru. Mengembalikan jumlah berita yang baru pertama kali masuk.
     *
     * @param  list<array<string, mixed>>  $daftar
     */
    private function simpan(array $daftar): int
    {
        $disk = Storage::disk('public');
        $id = array_column($daftar, 'id');
        $lama = Berita::query()->whereIn('id', $id)->get()->keyBy('id');
        $baru = 0;

        $dibuang = DB::transaction(function () use ($daftar, $lama, $id, $disk, &$baru): Collection {
            foreach ($daftar as $data) {
                $berita = $lama->get($data['id']) ?? new Berita(['id' => $data['id']]);

                if (! $berita->exists) {
                    $baru++;
                }

                $sampulLokal = $data['sampul_url'] ? self::jalurLokal($data['id'], $data['sampul_url']) : null;

                $berita->fill([
                    ...$data,
                    'sampul_lokal' => $sampulLokal && $disk->exists($sampulLokal) ? $sampulLokal : null,
                    'foto' => array_map(function (string $url) use ($data, $disk): array {
                        $jalur = self::jalurLokal($data['id'], $url);

                        return ['url' => $url, 'lokal' => $disk->exists($jalur) ? $jalur : null];
                    }, $data['foto']),
                ])->save();
            }

            // Jawaban yang terlalu pendek bisa berarti sumber sedang bermasalah: jangan buang apa pun.
            if (count($daftar) < min(5, $this->pengaturan->ambil('jumlah_berita'))) {
                return collect();
            }

            $dibuang = Berita::query()->whereNotIn('id', $id)->pluck('id');
            Berita::query()->whereIn('id', $dibuang)->delete();

            return $dibuang;
        });

        foreach ($dibuang as $idDibuang) {
            $disk->deleteDirectory("berita/{$idDibuang}");
        }

        return $baru;
    }

    /**
     * Mengunduh sampul dan foto yang belum ada salinannya untuk semua berita tersimpan, termasuk yang antre dan
     * disembunyikan: berita yang naik ke layar karena berita lain disembunyikan (atau dibuka lagi) langsung punya
     * salinan, walau internet sedang putus. Berita yang sedang tayang diunduh lebih dulu.
     * Mengembalikan jumlah gambar yang gagal diunduh.
     */
    private function salinGambar(): int
    {
        $disk = Storage::disk('public');
        $berita = Berita::query()->orderByDesc('tampil')->orderByDesc('terbit_at')->orderByDesc('id')->get();

        /** @var array<string, array{berita: Berita, indeks: int|null, url: string, jalur: string}> $tugas */
        $tugas = [];

        foreach ($berita as $item) {
            if ($item->sampul_url && ! $item->sampul_lokal) {
                $tugas["sampul-{$item->id}"] = [
                    'berita' => $item,
                    'indeks' => null,
                    'url' => $item->sampul_url,
                    'jalur' => self::jalurLokal($item->id, $item->sampul_url),
                ];
            }

            foreach ($item->foto as $indeks => $foto) {
                if (! $foto['lokal']) {
                    $tugas["foto-{$item->id}-{$indeks}"] = [
                        'berita' => $item,
                        'indeks' => $indeks,
                        'url' => $foto['url'],
                        'jalur' => self::jalurLokal($item->id, $foto['url']),
                    ];
                }
            }
        }

        $gagal = 0;

        foreach (array_chunk($tugas, 24, true) as $kelompok) {
            $respons = Http::pool(
                fn (Pool $pool): array => collect($kelompok)
                    ->map(fn (array $t, string $kunci) => $pool->as($kunci)
                        ->withUserAgent(self::AGEN)
                        ->connectTimeout(10)
                        ->timeout(60)
                        ->get($t['url']))
                    ->values()
                    ->all(),
                concurrency: self::KONKURENSI_UNDUH,
            );

            foreach ($kelompok as $kunci => $t) {
                $jawaban = $respons[$kunci] ?? null;

                if (! $this->gambarValid($jawaban)) {
                    $gagal++;

                    continue;
                }

                $disk->put($t['jalur'], $jawaban->body());

                if ($t['indeks'] === null) {
                    $t['berita']->sampul_lokal = $t['jalur'];
                } else {
                    $foto = $t['berita']->foto;
                    $foto[$t['indeks']]['lokal'] = $t['jalur'];
                    $t['berita']->foto = $foto;
                }
            }
        }

        $berita->each(fn (Berita $item): bool => $item->isDirty() ? $item->save() : true);

        return $gagal;
    }

    private function gambarValid(mixed $jawaban): bool
    {
        return $jawaban instanceof Response
            && $jawaban->successful()
            && str_starts_with(strtolower((string) $jawaban->header('Content-Type')), 'image/')
            && strlen($jawaban->body()) >= self::UKURAN_GAMBAR_MIN;
    }

    /**
     * Nama berkas lokal yang tetap untuk satu alamat gambar, supaya gambar yang sudah tersalin dikenali lagi.
     */
    public static function jalurLokal(int $idBerita, string $url): string
    {
        $ekstensi = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        $ekstensi = in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp'], true) ? $ekstensi : 'jpg';

        return "berita/{$idBerita}/".substr(sha1($url), 0, 16).".{$ekstensi}";
    }

    /**
     * Penarikan yang tercatat "berjalan" lebih dari 15 menit pasti sudah terhenti (kontainer dimatikan, dsb.).
     */
    private function tandaiYangTerhenti(): void
    {
        SinkronLog::query()
            ->where('status', SinkronLog::BERJALAN)
            ->where('mulai_at', '<', now()->subMinutes(15))
            ->update(['status' => SinkronLog::GAGAL, 'pesan' => 'Terhenti sebelum selesai.', 'selesai_at' => now()]);
    }

    private function rapikanLog(): void
    {
        $batas = SinkronLog::query()->orderByDesc('id')->skip(self::LOG_DISIMPAN)->value('id');

        if ($batas !== null) {
            SinkronLog::query()->where('id', '<=', $batas)->delete();
        }
    }
}
