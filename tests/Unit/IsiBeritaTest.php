<?php

namespace Tests\Unit;

use App\Support\IsiBerita;
use PHPUnit\Framework\TestCase;

class IsiBeritaTest extends TestCase
{
    public function test_teks_menguraikan_entitas_dan_merapikan_spasi(): void
    {
        $this->assertSame(
            'Pemkot – Kendari Maju',
            IsiBerita::teks("Pemkot &#8211; Kendari&nbsp;\n <b>Maju</b>"),
        );
    }

    public function test_bersihkan_hanya_menyisakan_tag_yang_diizinkan_tanpa_atribut(): void
    {
        $html = '<p class="wp-block-paragraph" onclick="evil()">Halo <a href="javascript:alert(1)">tautan</a> '
            .'<strong>tebal</strong> <span style="color:red">merah</span></p>'
            .'<figure class="wp-block-gallery"><figure><img src="https://x.test/a.jpg"></figure></figure>'
            .'<script>alert(1)</script><p></p><p>&nbsp;</p>'
            .'<h1>Judul</h1><div class="wrap">Teks div</div>'
            .'<ul><li>Satu</li><li> </li><li><em>Dua</em></li></ul>';

        $this->assertSame(
            "<p>Halo tautan <strong>tebal</strong> merah</p>\n<h2>Judul</h2>\n<p>Teks div</p>\n<ul><li>Satu</li><li><em>Dua</em></li></ul>",
            IsiBerita::bersihkan($html),
        );
    }

    public function test_bersihkan_meng_escape_teks_sumber(): void
    {
        $this->assertSame(
            '<p>5 &lt; 6 &amp; &quot;kutip&quot; &lt;script&gt;</p>',
            IsiBerita::bersihkan('<p>5 &lt; 6 &amp; "kutip" &lt;script&gt;</p>'),
        );
    }

    public function test_bersihkan_membuang_paragraf_baca_juga(): void
    {
        $this->assertSame(
            '<p>Isi berita.</p>',
            IsiBerita::bersihkan('<p>Isi berita.</p><p><strong>Baca juga:</strong> <a href="/lain">Berita lain</a></p>'),
        );
    }

    public function test_teks_lepas_dibungkus_menjadi_paragraf(): void
    {
        $this->assertSame(
            "<p>Teks lepas<br>baris dua</p>\n<p>Paragraf</p>",
            IsiBerita::bersihkan('Teks lepas<br>baris dua<p>Paragraf</p>'),
        );
    }

    public function test_paragraf_dalam_kutipan_tidak_menempel(): void
    {
        $this->assertSame(
            '<blockquote>Satu. Dua.</blockquote>',
            IsiBerita::bersihkan('<blockquote><p>Satu.</p><p>Dua.</p></blockquote>'),
        );
    }

    public function test_foto_memilih_varian_terlebar_maksimal_1600_tanpa_duplikat(): void
    {
        $html = '<figure><img src="https://b.test/up/foto-1024x683.jpeg" '
            .'srcset="https://b.test/up/foto-300x200.jpeg 300w, https://b.test/up/foto-1024x683.jpeg 1024w, '
            .'https://b.test/up/foto-1536x1024.jpeg 1536w, https://b.test/up/foto-2048x1365.jpeg 2048w"></figure>'
            .'<p><img src="https://b.test/up/foto-768x512.jpeg"></p>'
            .'<p><img src="https://b.test/up/ikon-150x150.png"></p>'
            .'<p><img src="https://b.test/up/animasi.gif"></p>'
            .'<p><img src="https://b.test/up/kedua.jpg" width="1200"></p>';

        $this->assertSame(
            ['https://b.test/up/foto-1536x1024.jpeg', 'https://b.test/up/kedua.jpg'],
            IsiBerita::foto($html),
        );
    }

    public function test_foto_terkecil_dipakai_bila_semua_varian_terlalu_lebar(): void
    {
        $html = '<img src="https://b.test/up/besar.jpeg" srcset="https://b.test/up/besar-2400x1600.jpeg 2400w, https://b.test/up/besar-1800x1200.jpeg 1800w">';

        $this->assertSame(['https://b.test/up/besar-1800x1200.jpeg'], IsiBerita::foto($html));
    }

    public function test_sampul_memilih_ukuran_proporsional_bukan_potongan_jnews(): void
    {
        $media = [
            'source_url' => 'https://b.test/asli.jpeg',
            'media_details' => ['sizes' => [
                'jnews-750x375' => ['source_url' => 'https://b.test/jnews.jpeg'],
                'large' => ['source_url' => 'https://b.test/large.jpeg'],
                '1536x1536' => ['source_url' => 'https://b.test/1536.jpeg'],
            ]],
        ];

        $this->assertSame('https://b.test/1536.jpeg', IsiBerita::sampul($media));
        $this->assertSame('https://b.test/asli.jpeg', IsiBerita::sampul(['source_url' => 'https://b.test/asli.jpeg']));
        $this->assertNull(IsiBerita::sampul(['code' => 'rest_forbidden']));
        $this->assertNull(IsiBerita::sampul(null));
    }

    public function test_jumlah_kata(): void
    {
        $this->assertSame(5, IsiBerita::jumlahKata('<p>Satu dua <strong>tiga</strong></p><p>empat lima</p>'));
        $this->assertSame(0, IsiBerita::jumlahKata(''));
    }
}
