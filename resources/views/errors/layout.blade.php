@php
    $sekarang = now('Asia/Makassar')->locale('id');
    $cobaLagi = (int) trim($__env->yieldContent('coba-lagi'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="dark">
    @if ($cobaLagi > 0)
        <meta http-equiv="refresh" content="{{ $cobaLagi }}">
    @endif
    <title>@yield('judul') · Berita Kota Kendari</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    {{-- Gaya ditulis di halaman, bukan lewat Vite: halaman galat harus tetap tampil walau aset build bermasalah. --}}
    <style>
        @font-face {
            font-family: 'Exo 2';
            font-style: normal;
            font-weight: 100 900;
            font-display: swap;
            src: url('{{ asset('fonts/exo-2/exo-2-latin.woff2') }}') format('woff2');
            unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
        }

        @font-face {
            font-family: 'Exo 2';
            font-style: normal;
            font-weight: 100 900;
            font-display: swap;
            src: url('{{ asset('fonts/exo-2/exo-2-latin-ext.woff2') }}') format('woff2');
            unicode-range: U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C4, U+2113, U+2C60-2C7F, U+A720-A7FF;
        }

        /*
          Keluarga warna layar (DESIGN.md): Dasar Malam sebagai bidang, Navy Kota hanya untuk pita, kuning hanya
          untuk langkah yang sedang berjalan. L = satu baris layar: 1/24 tinggi di video wall 4 x 3 panel, dan
          mengikuti lebar di layar tegak supaya tetap terbaca di ponsel.
        */
        :root {
            --kota: #173454;
            --dasar: #0b1c2f;
            --aksi: #1a5590;
            --aksi-terang: oklch(0.8 0.085 251);
            --sorot: #ffd447;
            --tinta: oklch(0.965 0.008 250);
            --redup: oklch(0.965 0.008 250 / 0.62);
            --ease-layar: cubic-bezier(0.16, 1, 0.3, 1);
            --L: min(calc(100vh / 24), calc(100vw / 36));
            --tepi: calc(var(--L) * 0.9);
        }

        @media (max-aspect-ratio: 4 / 5) {
            :root {
                --L: min(calc(100vw / 13), calc(100vh / 22));
            }
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            min-height: 100%;
            background: var(--dasar);
            color: var(--tinta);
            font-family: 'Exo 2', ui-sans-serif, system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        body {
            display: grid;
            grid-template-rows: auto 1fr;
            min-height: 100vh;
            min-height: 100dvh;
        }

        ::selection {
            background: var(--aksi);
            color: #fff;
        }

        .kepala {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: var(--tepi);
            min-height: var(--L);
            padding-inline: var(--tepi);
            background: var(--kota);
            box-shadow: 0 calc(var(--L) * 0.08) calc(var(--L) * 0.5) rgb(0 0 0 / 0.35);
            position: relative;
            z-index: 1;
        }

        .merek {
            display: flex;
            align-items: center;
            gap: calc(var(--L) * 0.4);
            min-width: 0;
            color: inherit;
            text-decoration: none;
        }

        .merek img {
            height: calc(var(--L) * 0.78);
            width: auto;
        }

        .nama {
            font-size: calc(var(--L) * 0.52);
            font-weight: 800;
            letter-spacing: 0.035em;
            text-transform: uppercase;
            line-height: 1;
            white-space: nowrap;
        }

        .instansi {
            font-size: calc(var(--L) * 0.4);
            font-weight: 500;
            line-height: 1;
            color: var(--aksi-terang);
            padding-inline-start: calc(var(--L) * 0.4);
            border-inline-start: 1px solid rgb(255 255 255 / 0.28);
            white-space: nowrap;
        }

        .waktu {
            display: flex;
            align-items: baseline;
            gap: calc(var(--L) * 0.35);
            line-height: 1;
            white-space: nowrap;
        }

        .tanggal {
            font-size: calc(var(--L) * 0.42);
            font-weight: 500;
            color: var(--aksi-terang);
        }

        .jam {
            display: inline-flex;
            align-items: baseline;
            font-size: calc(var(--L) * 0.6);
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            letter-spacing: 0.01em;
        }

        /*
          Jam berdetik, sama dengan pita kepala layar: tiap angka di slotnya sendiri, angka lama dan baru menumpuk di
          sel grid yang sama, dan masker vertikal membuatnya muncul dan hilang di tepi slot seperti penghitung mekanis.
        */
        .jam .slot {
            display: inline-grid;
            padding-block: 0.28em;
            margin-block: -0.28em;
            mask-image: linear-gradient(to bottom, transparent, #000 0.24em, #000 calc(100% - 0.24em), transparent);
            mask-repeat: no-repeat;
        }

        .jam .angka {
            grid-area: 1 / 1;
        }

        .jam .pemisah {
            padding-inline: 0.03em;
        }

        .jam .detik {
            color: var(--aksi-terang);
        }

        .zona {
            font-size: calc(var(--L) * 0.36);
            font-weight: 700;
            letter-spacing: 0.06em;
            color: var(--aksi-terang);
        }

        /* Isi galat: susunan yang sama dengan keadaan "Menyiapkan berita" di layar. */
        .galat {
            display: grid;
            place-content: center;
            justify-items: center;
            gap: calc(var(--L) * 0.6);
            padding: calc(var(--L) * 1.5) var(--tepi);
            text-align: center;
        }

        .galat > * {
            margin: 0;
            animation: baris-masuk 700ms var(--ease-layar) both;
        }

        .galat > :nth-child(2) { animation-delay: 110ms; }
        .galat > :nth-child(3) { animation-delay: 220ms; }
        .galat > :nth-child(4) { animation-delay: 330ms; }
        .galat > :nth-child(5) { animation-delay: 440ms; }

        @keyframes baris-masuk {
            from {
                opacity: 0;
                transform: translateY(calc(var(--L) * 0.3));
            }
        }

        h1 {
            max-width: 22ch;
            font-size: calc(var(--L) * 1.1);
            line-height: 1.2;
            font-weight: 750;
            text-wrap: balance;
        }

        .pesan {
            max-width: 40ch;
            font-size: calc(var(--L) * 0.55);
            line-height: 1.45;
            color: var(--aksi-terang);
            text-wrap: pretty;
        }

        .pesan b {
            font-weight: 650;
            color: var(--tinta);
            overflow-wrap: anywhere;
        }

        .tindakan {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: calc(var(--L) * 0.35);
            margin-top: calc(var(--L) * 0.2);
        }

        .tombol {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: calc(var(--L) * 1.05);
            padding: calc(var(--L) * 0.2) calc(var(--L) * 0.6);
            border: 1px solid transparent;
            border-radius: 3px;
            font: inherit;
            font-size: calc(var(--L) * 0.42);
            font-weight: 600;
            line-height: 1.2;
            color: #fff;
            background: var(--aksi);
            text-decoration: none;
            cursor: pointer;
            transition: background-color 200ms var(--ease-layar), border-color 200ms var(--ease-layar);
        }

        .tombol:hover {
            background: var(--kota);
        }

        .tombol-kedua {
            background: transparent;
            border-color: rgb(255 255 255 / 0.28);
            color: var(--tinta);
        }

        .tombol-kedua:hover {
            background: transparent;
            border-color: var(--aksi-terang);
        }

        .tombol:focus-visible {
            outline: 2px solid var(--aksi-terang);
            outline-offset: 2px;
        }

        /* Garis kuning terisi sampai halaman mencoba lagi sendiri; kuning hanya untuk langkah yang sedang berjalan. */
        .garis-tunggu {
            width: calc(var(--L) * 6);
            height: calc(var(--L) * 0.1);
            border-radius: 2px;
            background: rgb(255 255 255 / 0.15);
            overflow: hidden;
        }

        .garis-tunggu::after {
            content: '';
            display: block;
            height: 100%;
            background: var(--sorot);
            transform-origin: left center;
            animation: isi-tunggu var(--lama, 30s) linear both;
        }

        @keyframes isi-tunggu {
            from {
                transform: scaleX(0);
            }
        }

        .catatan {
            font-size: calc(var(--L) * 0.4);
            line-height: 1.4;
            color: var(--redup);
            font-variant-numeric: tabular-nums;
        }

        @media (max-aspect-ratio: 4 / 5) {
            .instansi {
                display: none;
            }

            .kepala {
                min-height: calc(var(--L) * 1.4);
            }

            .tanggal {
                display: none;
            }

            .tombol {
                min-height: calc(var(--L) * 1.5);
                padding-inline: calc(var(--L) * 0.7);
                font-size: calc(var(--L) * 0.5);
            }

            .catatan {
                font-size: calc(var(--L) * 0.45);
            }
        }

        @media (max-width: 22rem) {
            .zona {
                display: none;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .galat > * {
                animation: none;
            }
        }
    </style>
</head>
<body>
    <header class="kepala">
        <a class="merek" href="{{ url('/') }}">
            <img src="{{ asset('image/lambang-kota-kendari.png') }}" alt="">
            <span class="nama">Berita Kota Kendari</span>
            <span class="instansi">Dinas Komunikasi dan Informatika</span>
        </a>
        <div class="waktu">
            <span class="tanggal" data-tanggal>{{ $sekarang->translatedFormat('l, j F Y') }}</span>
            <span class="jam" data-jam>{{ $sekarang->format('H.i') }}<span class="detik">.{{ $sekarang->format('s') }}</span></span>
            <span class="zona">WITA</span>
        </div>
    </header>

    <main class="galat">
        <h1>@yield('judul')</h1>
        <p class="pesan">@yield('pesan')</p>

        @if ($cobaLagi > 0)
            <div class="garis-tunggu" style="--lama: {{ $cobaLagi }}s" aria-hidden="true"></div>
        @endif

        @hasSection('tindakan')
            <div class="tindakan">@yield('tindakan')</div>
        @endif

        <p class="catatan">
            @if ($cobaLagi > 0)
                Dicoba lagi otomatis setiap {{ $cobaLagi }} detik ·
            @endif
            Kode galat @yield('kode')
        </p>
    </main>

    {{-- Jam berdetik tanpa Alpine atau Vite: salinan komponen jamDetik di resources/js/layar.js. --}}
    <script>
        (() => {
            const jam = document.querySelector('[data-jam]');
            const tanggal = document.querySelector('[data-tanggal]');

            if (!jam || !window.Intl || !Element.prototype.animate) {
                return;
            }

            const ZONA = 'Asia/Makassar';
            const GULIR_MS = 480;
            const EASING = 'cubic-bezier(0.65, 0, 0.25, 1)';
            const BERUNTUN_MS = 70;
            const JARAK = '1.3em';
            const formatJam = new Intl.DateTimeFormat('en-GB', { timeZone: ZONA, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' });
            const formatTanggal = new Intl.DateTimeFormat('id-ID', { timeZone: ZONA, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            const gerakKurang = window.matchMedia('(prefers-reduced-motion: reduce)');
            const angkaSekarang = () => formatJam.format(new Date()).replace(/\D/g, '');

            const buatAngka = (angka) => {
                const elemen = document.createElement('span');
                elemen.className = 'angka';
                elemen.textContent = angka;

                return elemen;
            };

            let nilai = angkaSekarang();
            const slot = [];
            jam.replaceChildren();

            [...nilai].forEach((angka, i) => {
                if (i === 2 || i === 4) {
                    const pemisah = document.createElement('span');
                    pemisah.className = i === 4 ? 'pemisah detik' : 'pemisah';
                    pemisah.textContent = '.';
                    jam.append(pemisah);
                }

                const wadah = document.createElement('span');
                wadah.className = i >= 4 ? 'slot detik' : 'slot';
                wadah.append(buatAngka(angka));
                jam.append(wadah);
                slot.push(wadah);
            });

            const gantiAngka = (wadah, angka, tunda) => {
                while (wadah.children.length > 1) {
                    wadah.firstElementChild.remove();
                }

                const lama = wadah.firstElementChild;
                const baru = buatAngka(angka);
                wadah.append(baru);

                if (!lama || document.visibilityState === 'hidden') {
                    lama?.remove();
                    return;
                }

                if (gerakKurang.matches) {
                    lama.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 120, delay: tunda, fill: 'forwards' }).finished.then(() => lama.remove(), () => {});
                    baru.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 180, delay: tunda + 120, fill: 'backwards' });
                    return;
                }

                const gerak = { duration: GULIR_MS, delay: tunda, easing: EASING };
                lama.animate(
                    [{ transform: 'translateY(0)', filter: 'blur(0)' }, { transform: `translateY(-${JARAK})`, filter: 'blur(0.06em)' }],
                    { ...gerak, fill: 'forwards' },
                ).finished.then(() => lama.remove(), () => {});
                baru.animate(
                    [{ transform: `translateY(${JARAK})`, filter: 'blur(0.06em)' }, { transform: 'translateY(0)', filter: 'blur(0)' }],
                    { ...gerak, fill: 'backwards' },
                );
            };

            const detak = () => {
                const kini = angkaSekarang();
                let urutan = 0;

                for (let i = kini.length - 1; i >= 0; i--) {
                    if (kini[i] !== nilai[i]) {
                        gantiAngka(slot[i], kini[i], urutan++ * BERUNTUN_MS);
                    }
                }

                nilai = kini;

                if (tanggal) {
                    tanggal.textContent = formatTanggal.format(new Date());
                }

                setTimeout(detak, 1000 - (Date.now() % 1000) + 10);
            };

            setTimeout(detak, 1000 - (Date.now() % 1000) + 10);
        })();
    </script>
</body>
</html>
