<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ config('app.name') }} · Layar Command Center</title>
    <link rel="icon" type="image/png" href="/image/lambang-kota-kendari.png">
    <link rel="preload" href="/fonts/exo-2/exo-2-latin.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/layar.css', 'resources/js/layar.js'])
</head>
<body>
    <script type="application/json" id="data-awal">@json($awal)</script>

    <main
        class="panggung"
        x-data="layar"
        x-cloak
        :style="gayaPanggung"
        :class="[fase === 'sampul' ? 'fase-sampul' : 'fase-baca', jeda ? 'jeda' : '', kisi.tegak ? 'tegak' : '', kursorTampil ? '' : 'kursor-sembunyi']"
    >
        <header class="kepala">
            <div class="merek">
                <img class="lambang" src="/image/lambang-kota-kendari.png" alt="Lambang Kota Kendari">
                <span class="nama">Berita Kota Kendari</span>
                <span class="instansi">Dinas Komunikasi dan Informatika</span>
            </div>
            <div class="waktu">
                <span class="tanggal" x-text="tanggalSekarang"></span>
                <span class="jam" x-data="jamDetik"></span>
                <span class="zona">WITA</span>
            </div>
        </header>

        <section class="media" :hidden="!tayang" aria-hidden="true">
            <div class="latar" x-show="latar">
                <img :src="latar" alt="" decoding="async" @@error="latar && gambarRusak(latar)">
            </div>

            <img class="cadangan" src="/image/lambang-kota-kendari.png" alt="" x-show="!latar && !adaSampul">

            <template x-for="(alamat, i) in foto" :key="alamat">
                <img class="foto" :class="{ aktif: fase === 'baca' && i === fotoAktif }" :src="alamat" alt="" decoding="async" @@error="gambarRusak(alamat)">
            </template>

            <div class="poster" :style="{ opacity: tampilPoster ? 1 : 0 }">
                <img x-show="adaSampul" :src="tayang?.sampul" alt="" decoding="async" @@error="tayang?.sampul && gambarRusak(tayang.sampul)">
            </div>
        </section>

        <article :hidden="!tayang">
            <div class="kepala-berita">
                <div class="meta">
                    <span class="urutan" x-text="`Berita ${nomor} dari ${jumlah}`"></span>
                    <span x-text="tayang?.tanggal"></span>
                    <span class="titik"></span>
                    <span x-text="`${tayang?.jam ?? ''} WITA`"></span>
                    <span class="baru" x-show="baru">BARU</span>
                </div>
                <h1 class="judul" x-ref="judul" x-text="tayang?.judul"></h1>
            </div>

            <p class="dek" x-show="dek && kisi.barisDek > 0" x-text="dek"></p>

            <div class="jendela-isi">
                <div class="isi" x-ref="isi" x-html="tayang?.isi_html ?? ''"></div>
            </div>
        </article>

        <footer class="kaki" :hidden="!tayang">
            <div class="berikutnya">
                <span class="label" x-show="jumlah > 1">Berikutnya</span>
                <span class="judul-berikut" x-show="jumlah > 1" x-text="berikut?.judul"></span>
            </div>
            <div class="kemajuan">
                <div class="segmen-daftar">
                    <template x-for="(s, i) in segmen" :key="`${tayang?.id}-${putaran}-${i}-${s.detik}`">
                        <div
                            class="segmen"
                            :class="{ sampul: i === 0, selesai: i < langkah, berjalan: i === langkah }"
                            :style="{ '--durasi': `${s.detik}s` }"
                        ><div class="isi-segmen"></div></div>
                    </template>
                </div>
                <span class="keterangan" x-show="diperbaruiTeks">Diperbarui <b x-text="diperbaruiTeks"></b> WITA</span>
                <span class="keterangan">berita.kendarikota.go.id</span>
            </div>
        </footer>

        <section class="kosong" x-show="siap && !tayang">
            <img src="/image/lambang-kota-kendari.png" alt="">
            <h1>Menyiapkan berita…</h1>
            <p>Layar sedang mengambil berita terbaru dari berita.kendarikota.go.id. Tayangan mulai sendiri begitu berita tersedia.</p>
            <div class="garis-tunggu"></div>
        </section>

        <div class="kalibrasi" x-show="kalibrasi">
            <template x-for="x in panelKalibrasi.tegak" :key="`v${x}`">
                <div class="garis-v" :style="{ left: `${x}%` }"></div>
            </template>
            <template x-for="y in panelKalibrasi.datar" :key="`h${y}`">
                <div class="garis-h" :style="{ top: `${y}%` }"></div>
            </template>
            <template x-for="l in panelKalibrasi.label" :key="l.kunci">
                <span class="label-panel" :style="{ left: `${l.kiri}%`, top: `${l.atas}%` }" x-text="l.teks"></span>
            </template>
            <svg viewBox="0 0 100 100" style="width: 72vh; height: 72vh" fill="none" stroke="#ffd447" stroke-width="0.35">
                <circle cx="50" cy="50" r="49.5" />
                <rect x="14.6" y="14.6" width="70.8" height="70.8" />
                <path d="M50 0v100M0 50h100" />
            </svg>
            <p class="petunjuk">
                Kalibrasi <span x-text="panelKalibrasi.ukuran"></span>: garis kuning harus jatuh tepat di bezel dan tidak ada baris judul yang terpotong bezel.
                Lingkaran harus bulat dan kotak harus persegi; bila lonjong, atur output PC ke 3840×1620 atau 2560×1080.
            </p>
        </div>
    </main>
</body>
</html>
