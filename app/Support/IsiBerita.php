<?php

namespace App\Support;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;

/**
 * Mengubah HTML isi berita dari WordPress menjadi bahan layar: teks polos untuk judul, HTML paragraf yang
 * bersih untuk halaman baca, dan daftar foto dokumentasi.
 *
 * HTML keluaran disusun ulang dari daftar tag yang diizinkan, tanpa atribut apa pun, jadi tidak ada skrip,
 * gaya, atau tautan dari sumber yang ikut sampai ke layar.
 */
class IsiBerita
{
    /** Tag blok yang dipertahankan, dengan pemetaan judul ke tingkat yang dipakai layar. */
    private const BLOK = [
        'p' => 'p',
        'h1' => 'h2',
        'h2' => 'h2',
        'h3' => 'h3',
        'h4' => 'h4',
        'h5' => 'h4',
        'h6' => 'h4',
        'ul' => 'ul',
        'ol' => 'ol',
        'li' => 'li',
        'blockquote' => 'blockquote',
    ];

    /** Tag sebaris yang dipertahankan. */
    private const SEBARIS = ['strong' => 'strong', 'b' => 'strong', 'em' => 'em', 'i' => 'em'];

    /** Tag sebaris lain: tag-nya dibuang, teksnya tetap. */
    private const SEBARIS_LEPAS = [
        'a', 'span', 'u', 's', 'small', 'sup', 'sub', 'mark', 'abbr', 'code', 'time', 'cite', 'q', 'font', 'label',
    ];

    /** Tag yang dibuang beserta seluruh isinya. */
    private const BUANG = [
        'figure', 'figcaption', 'img', 'picture', 'iframe', 'script', 'style', 'noscript', 'video', 'audio',
        'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'table', 'svg', 'canvas', 'template',
    ];

    /** Lebar foto yang dicari: cukup tajam untuk separuh video wall tanpa mengunduh berkas asli 2.5K. */
    private const LEBAR_FOTO_MAKS = 1600;

    /** Foto lebih kecil dari ini hanya ikon atau gambar kecil di isi, bukan foto dokumentasi. */
    private const LEBAR_FOTO_MIN = 600;

    /**
     * Teks polos: tag dibuang, entitas diuraikan, spasi dirapikan.
     */
    public static function teks(?string $html): string
    {
        $html = preg_replace('#<br\s*/?>|</(p|div|li|h[1-6]|blockquote|td|th)>#i', ' ', (string) $html);
        $teks = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $teks)));
    }

    /**
     * HTML isi berita yang aman dan hanya berisi paragraf, subjudul, daftar, kutipan, dan penekanan.
     */
    public static function bersihkan(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        $dokumen = HTMLDocument::createFromString('<!DOCTYPE html><html><body>'.$html.'</body></html>', LIBXML_NOERROR);

        $blok = [];
        $sisa = '';

        foreach ($dokumen->body->childNodes as $anak) {
            self::kumpulkanBlok($anak, $blok, $sisa);
        }

        self::tutupSisa($blok, $sisa);

        return implode("\n", $blok);
    }

    /**
     * Jumlah kata teks polos, untuk menghitung lama tiap halaman baca.
     */
    public static function jumlahKata(?string $html): int
    {
        $teks = self::teks($html);

        return $teks === '' ? 0 : count(preg_split('/\s+/u', $teks));
    }

    /**
     * Alamat foto dokumentasi di isi berita, urut seperti di berita, tanpa duplikat.
     *
     * @return list<string>
     */
    public static function foto(?string $html): array
    {
        if (blank($html)) {
            return [];
        }

        $dokumen = HTMLDocument::createFromString('<!DOCTYPE html><html><body>'.$html.'</body></html>', LIBXML_NOERROR);
        $hasil = [];

        foreach ($dokumen->querySelectorAll('img') as $gambar) {
            $pilihan = self::pilihSumberGambar($gambar);

            if ($pilihan === null) {
                continue;
            }

            $kunci = self::kunciBerkas($pilihan);

            if (! isset($hasil[$kunci])) {
                $hasil[$kunci] = $pilihan;
            }
        }

        return array_values($hasil);
    }

    /**
     * Alamat sampul (poster) berita dari objek media WordPress: ukuran proporsional terbesar yang wajar.
     * Ukuran `jnews-*` sengaja dilewati karena memotong poster 4:5 menjadi lanskap.
     *
     * @param  array<string, mixed>|null  $media
     */
    public static function sampul(?array $media): ?string
    {
        if (! is_array($media) || isset($media['code'])) {
            return null;
        }

        foreach (['2048x2048', '1536x1536', 'large', 'medium_large'] as $ukuran) {
            $url = data_get($media, "media_details.sizes.{$ukuran}.source_url");

            if (filled($url)) {
                return $url;
            }
        }

        return data_get($media, 'source_url') ?: null;
    }

    /**
     * Mengubah satu simpul menjadi blok HTML bersih. Teks dan tag sebaris yang berdiri di luar paragraf
     * dikumpulkan di $sisa lalu dibungkus menjadi paragraf sendiri.
     *
     * @param  list<string>  $blok
     */
    private static function kumpulkanBlok(Node $simpul, array &$blok, string &$sisa): void
    {
        if ($simpul instanceof Text) {
            $sisa .= htmlspecialchars($simpul->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8');

            return;
        }

        if (! $simpul instanceof Element) {
            return;
        }

        $nama = strtolower($simpul->localName);

        if (in_array($nama, self::BUANG, true)) {
            return;
        }

        if ($nama === 'br') {
            $sisa .= '<br>';

            return;
        }

        if (isset(self::SEBARIS[$nama]) || in_array($nama, self::SEBARIS_LEPAS, true)) {
            $sisa .= self::elemenSebaris($simpul);

            return;
        }

        if (! isset(self::BLOK[$nama])) {
            if (self::punyaAnakBlok($simpul)) {
                foreach ($simpul->childNodes as $anak) {
                    self::kumpulkanBlok($anak, $blok, $sisa);
                }

                return;
            }

            // Pembungkus blok lain (div, section, ...) tanpa blok di dalamnya: satu paragraf sendiri.
            $nama = 'p';
        }

        self::tutupSisa($blok, $sisa);

        $tag = $nama === 'li' ? 'p' : self::BLOK[$nama];

        if (in_array($tag, ['ul', 'ol'], true)) {
            $butir = [];

            foreach ($simpul->childNodes as $anak) {
                if ($anak instanceof Element && strtolower($anak->localName) === 'li') {
                    $isi = self::rapikanSebaris(self::sebaris($anak));

                    if ($isi !== '') {
                        $butir[] = "<li>{$isi}</li>";
                    }
                }
            }

            if ($butir !== []) {
                $blok[] = "<{$tag}>".implode('', $butir)."</{$tag}>";
            }

            return;
        }

        $isi = self::rapikanSebaris(self::sebaris($simpul));

        if ($isi !== '' && ! self::tautanBacaJuga($isi)) {
            $blok[] = "<{$tag}>{$isi}</{$tag}>";
        }
    }

    /**
     * Isi sebaris sebuah elemen: teks ter-escape plus tag penekanan yang diizinkan.
     */
    private static function sebaris(Node $simpul): string
    {
        $hasil = '';

        foreach ($simpul->childNodes as $anak) {
            if ($anak instanceof Text) {
                $hasil .= htmlspecialchars($anak->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8');

                continue;
            }

            if (! $anak instanceof Element) {
                continue;
            }

            $nama = strtolower($anak->localName);

            if (in_array($nama, self::BUANG, true)) {
                continue;
            }

            if ($nama === 'br') {
                $hasil .= '<br>';

                continue;
            }

            $hasil .= self::elemenSebaris($anak);

            // Blok yang diratakan ke dalam satu baris (paragraf di dalam kutipan, butir bertingkat) diberi jarak.
            if (! isset(self::SEBARIS[$nama]) && ! in_array($nama, self::SEBARIS_LEPAS, true)) {
                $hasil .= ' ';
            }
        }

        return $hasil;
    }

    /**
     * Satu elemen sebaris: dibungkus <strong>/<em> bila penekanan, selain itu hanya isinya.
     */
    private static function elemenSebaris(Element $elemen): string
    {
        $nama = strtolower($elemen->localName);

        if (in_array($nama, self::BUANG, true)) {
            return '';
        }

        $isi = self::sebaris($elemen);

        if (isset(self::SEBARIS[$nama]) && trim(strip_tags($isi)) !== '') {
            $tag = self::SEBARIS[$nama];

            return "<{$tag}>{$isi}</{$tag}>";
        }

        return $isi;
    }

    /**
     * @param  list<string>  $blok
     */
    private static function tutupSisa(array &$blok, string &$sisa): void
    {
        $isi = self::rapikanSebaris($sisa);
        $sisa = '';

        if ($isi !== '' && ! self::tautanBacaJuga($isi)) {
            $blok[] = "<p>{$isi}</p>";
        }
    }

    private static function punyaAnakBlok(Element $elemen): bool
    {
        foreach ($elemen->childNodes as $anak) {
            if ($anak instanceof Element) {
                $nama = strtolower($anak->localName);

                if (isset(self::BLOK[$nama]) || in_array($nama, self::BUANG, true) || self::punyaAnakBlok($anak)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Merapikan spasi dan membuang <br> di awal/akhir. Paragraf yang hanya berisi spasi menjadi kosong.
     */
    private static function rapikanSebaris(string $html): string
    {
        $html = str_replace(["\u{00A0}", '&nbsp;'], ' ', $html);
        $html = preg_replace('/\s+/u', ' ', $html);
        $html = preg_replace('/^(\s*<br>\s*)+|(\s*<br>\s*)+$/u', '', $html);

        return trim(strip_tags($html)) === '' ? '' : trim($html);
    }

    /**
     * "Baca juga: ..." adalah tautan ke berita lain, tidak berguna di layar yang tidak bisa diklik.
     */
    private static function tautanBacaJuga(string $html): bool
    {
        return (bool) preg_match('/^\s*(<[^>]+>\s*)*baca\s+juga\b/iu', $html);
    }

    /**
     * Kandidat terbaik dari srcset/src sebuah <img>: terlebar yang tidak melebihi LEBAR_FOTO_MAKS.
     */
    private static function pilihSumberGambar(Element $gambar): ?string
    {
        $kandidat = [];

        foreach (explode(',', (string) $gambar->getAttribute('srcset')) as $bagian) {
            if (preg_match('/^\s*(\S+)\s+(\d+)w\s*$/', $bagian, $cocok)) {
                $kandidat[$cocok[1]] = (int) $cocok[2];
            }
        }

        $src = trim((string) $gambar->getAttribute('src'));

        if ($src !== '' && ! isset($kandidat[$src])) {
            $kandidat[$src] = (int) ($gambar->getAttribute('width') ?: self::lebarDariNama($src) ?: 0);
        }

        $kandidat = array_filter(
            $kandidat,
            fn (string $url): bool => str_starts_with($url, 'http') && preg_match('/\.(jpe?g|png|webp)(\?|$)/i', $url),
            ARRAY_FILTER_USE_KEY,
        );

        if ($kandidat === []) {
            return null;
        }

        $diketahui = array_filter($kandidat, fn (int $lebar): bool => $lebar > 0);
        $muat = array_filter($diketahui, fn (int $lebar): bool => $lebar <= self::LEBAR_FOTO_MAKS);

        if ($muat !== []) {
            arsort($muat);
            $url = array_key_first($muat);
        } elseif ($diketahui !== []) {
            asort($diketahui);
            $url = array_key_first($diketahui);
        } else {
            $url = array_key_first($kandidat);
        }

        return $kandidat[$url] !== 0 && $kandidat[$url] < self::LEBAR_FOTO_MIN ? null : $url;
    }

    /**
     * Lebar dari nama berkas WordPress seperti "foto-1024x683.jpeg".
     */
    private static function lebarDariNama(string $url): ?int
    {
        return preg_match('/-(\d{2,5})x\d{2,5}\.[a-z]+(\?|$)/i', $url, $cocok) ? (int) $cocok[1] : null;
    }

    /**
     * Kunci berkas asli tanpa akhiran ukuran, supaya varian ukuran dari foto yang sama dianggap satu foto.
     */
    private static function kunciBerkas(string $url): string
    {
        $jalur = (string) parse_url($url, PHP_URL_PATH);

        return preg_replace('/(-\d{2,5}x\d{2,5}|-scaled)(?=\.[a-z]+$)/i', '', $jalur);
    }
}
