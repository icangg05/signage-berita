import Alpine from 'alpinejs';

/**
 * Mesin layar video wall Berita Kota Kendari.
 *
 * Tiap berita: fase sampul (poster + judul besar) lalu fase baca (foto dokumentasi + isi yang bergulir pelan).
 * Data baru diperiksa tiap 30 detik lewat /api/layar/versi, perintah dari admin tiap 5 detik lewat
 * /api/layar/perintah (sekaligus tanda bagi admin bahwa layar masih terhubung). Berita yang sedang tayang tidak pernah
 * diganti di tengah jalan, kecuali disembunyikan dari admin. Halaman dimuat ulang setiap pukul 06.00 dan
 * 18.00 WITA, saat admin meminta, atau (di batas antarberita) setelah aset diperbarui atau ada galat; selalu
 * hanya bila server terjangkau, supaya wall tidak pernah menampilkan halaman galat.
 */

const ZONA = 'Asia/Makassar';
const PERIKSA_MS = 30_000;
const PERINTAH_MS = 5_000;
// Pratinjau di Beranda admin memuat halaman ini dalam iframe: panggilannya tidak dihitung sebagai layar terhubung.
const DI_PRATINJAU = window.self !== window.top;
const ALAMAT_PERINTAH = DI_PRATINJAU ? '/api/layar/perintah?pratinjau=1' : '/api/layar/perintah';
/** Pratinjau yang ditahan untuk rekaman lepas sendiri setelah ini, bila perintah mulai dari Beranda tidak datang. */
const TAHAN_REKAM_MS = 15_000;
const JAM_MUAT_ULANG = [6, 18];
const WITA_MS = 8 * 60 * 60 * 1000;
const HARI_MS = 24 * 60 * 60 * 1000;
const BATAS_BARU_MS = 24 * 60 * 60 * 1000;
const KURSOR_DIAM_MS = 3000;

/**
 * Fase baca: diam sebentar sebelum dan sesudah bergulir, dan percepatan lembut di awal dan akhir gulir.
 * Jeda awal mencakup ±2 detik isi muncul baris demi baris, lalu sekitar 2,5 detik diam terbaca.
 */
const JEDA_AWAL_DETIK = 4.5;
const JEDA_AKHIR_DETIK = 4;
const LANDAI_DETIK = 1.5;
const MASUK_KUADRAT = 'cubic-bezier(0.333, 0, 0.667, 0.333)';
const KELUAR_KUADRAT = 'cubic-bezier(0.333, 0.667, 0.667, 1)';

/**
 * Isi muncul baris demi baris begitu judul mulai naik: tiap baris pudar sambil naik sedikit, beruntun dari atas.
 * Hanya baris yang terlihat di jendela yang dianimasikan; baris di bawahnya baru terlihat saat bergulir.
 */
const BARIS_MULAI_MS = 200;
const BARIS_BERUNTUN_MS = 110;
const BARIS_DURASI_MS = 700;
const BARIS_NAIK = 0.45;
const EASE_LAYAR = 'cubic-bezier(0.16, 1, 0.3, 1)';

/** Jam berdetik: satu putaran drum per angka, dan jeda antarangka saat beberapa angka berganti bersamaan. */
const DETAK_GULIR_MS = 480;
const DETAK_EASING = 'cubic-bezier(0.65, 0, 0.25, 1)';
const DETAK_BERUNTUN_MS = 70;
const JARAK_ANGKA = '1.3em';

/** Pilihan ukuran judul (kelipatan --L): [ukuran huruf, tinggi baris]. Tinggi baris membagi 8 baris panel. */
const JUDUL_SAMPUL = [
    [1.62, 2],
    [1.3, 1.6],
    [1.08, 4 / 3],
];
const JUDUL_BACA = [
    [1.16, 1.45],
    [0.98, 1.2],
    [0.84, 1.05],
];

const formatTanggal = new Intl.DateTimeFormat('id-ID', {
    timeZone: ZONA,
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});
const formatJam = new Intl.DateTimeFormat('id-ID', {
    timeZone: ZONA,
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
});
const formatJamDetik = new Intl.DateTimeFormat('en-GB', {
    timeZone: ZONA,
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hourCycle: 'h23',
});
const formatTanggalPendek =new Intl.DateTimeFormat('id-ID', { timeZone: ZONA, day: 'numeric', month: 'short' });

const jam = (tanggal) => formatJam.format(tanggal).replace(':', '.');
const batasi = (nilai, min, maks) => Math.min(maks, Math.max(min, nilai));
const geraknyaDikurangi = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

async function ambilJson(alamat) {
    const batal = new AbortController();
    const waktuHabis = setTimeout(() => batal.abort(), 10_000);

    try {
        const jawaban = await fetch(alamat, {
            cache: 'no-store',
            headers: { Accept: 'application/json' },
            signal: batal.signal,
        });

        if (!jawaban.ok) {
            throw new Error(`HTTP ${jawaban.status}`);
        }

        return await jawaban.json();
    } finally {
        clearTimeout(waktuHabis);
    }
}

/**
 * Waktu muat ulang terjadwal berikutnya (06.00 atau 18.00 WITA) sesudah `sekarang`, dalam milidetik epoch.
 * WITA selalu UTC+8 (tanpa waktu musim panas), jadi cukup geser tetap.
 */
function muatUlangTerjadwalBerikut(sekarang) {
    const awalHari = Math.floor((sekarang + WITA_MS) / HARI_MS) * HARI_MS - WITA_MS;

    for (const hari of [0, 1]) {
        for (const jam of JAM_MUAT_ULANG) {
            const saat = awalHari + hari * HARI_MS + jam * 60 * 60 * 1000;

            if (saat > sekarang) {
                return saat;
            }
        }
    }
}

Alpine.data('layar', () => ({
    data: { versi: '', build: '', diperbarui: null, pengaturan: {}, berita: [] },
    tayang: null,
    posisi: -1,
    posisiTerakhir: 0,
    sisipan: null,

    fase: 'sampul',
    langkah: 0,
    segmen: [],
    animasiGulir: null,
    fotoAktif: 0,
    gambarGagal: {},
    dek: '',

    siap: false,
    sesi: 0,
    /** Naik setiap kali berita dimulai (juga berita yang sama), supaya bilah kemajuan ikut mulai dari nol. */
    putaran: 0,
    transisiPolos: 0,
    jeda: false,
    kursorTampil: false,
    kalibrasiLokal: null,
    rasioLayar: window.innerWidth / window.innerHeight,
    tanggalSekarang: '',
    sekarang: Date.now(),

    buildAwal: '',
    muatUlangAwal: null,
    perluMuatUlang: false,
    muatUlangPada: 0,
    detak: Date.now(),

    timer: null,
    timerFungsi: null,
    timerSisa: 0,
    timerMulai: 0,
    timerFoto: null,
    transisi: null,
    tahanRekam: null,

    async init() {
        this.data = JSON.parse(document.getElementById('data-awal').textContent);
        this.buildAwal = this.data.build;
        this.muatUlangAwal = this.data.muat_ulang;
        this.muatUlangPada = muatUlangTerjadwalBerikut(Date.now());

        this.jalankanJam();
        this.pasangPengaman();
        this.pasangTombol();
        this.pasangKursor();
        this.jagaLayarMenyala();
        this.pasangMuatUlangTerjadwal();
        this.pasangPerintahRekam();

        setInterval(() => this.periksaPembaruan(), PERIKSA_MS);
        setInterval(() => this.periksaPerintah(), PERINTAH_MS);
        setInterval(() => this.awasiMesin(), PERIKSA_MS);

        let ubahUkuran;
        window.addEventListener('resize', () => {
            this.rasioLayar = window.innerWidth / window.innerHeight;
            clearTimeout(ubahUkuran);
            ubahUkuran = setTimeout(() => this.tayang && this.mulaiBerita(this.posisi < 0 ? 0 : this.posisi, false), 600);
        });

        await Promise.all([document.fonts.load('450 1em "Exo 2"'), document.fonts.load('750 1em "Exo 2"')]).catch(() => {});
        await document.fonts.ready;

        if (this.data.berita.length) {
            await this.mulaiBerita(0, false);
        }

        this.siap = true;
    },

    /* ---------- Turunan ---------- */

    get p() {
        return this.data.pengaturan;
    },

    get jumlah() {
        return this.data.berita.length;
    },

    /**
     * Kisi tata letak. Wall tanpa bezel (LED) atau kurang dari dua kolom panel memakai kisi maya 4 × 3;
     * wall satu baris panel memakai tiga baris maya supaya huruf tidak terlalu besar.
     */
    get kisi() {
        // Dibuka di layar tegak (ponsel, monitor diputar): foto di atas, isi satu kolom di bawahnya.
        if (this.rasioLayar < 1.2) {
            return { tegak: true, kolom: 1, baris: 3, kolomFoto: 0, kolomTeks: 1, judulSampulMaks: 8, barisDek: 2 };
        }

        const kolomAsli = Math.max(1, Number(this.p.panel_kolom) || 4);
        const barisAsli = Math.max(1, Number(this.p.panel_baris) || 3);
        const maya = this.p.tanpa_bezel || kolomAsli < 2;
        const kolom = maya ? 4 : kolomAsli;
        const baris = maya || barisAsli < 2 ? 3 : barisAsli;
        const kolomFoto = Math.floor(kolom / 2);
        const barisKaki = 1 + 0.5;

        return {
            tegak: false,
            kolom,
            baris,
            kolomFoto,
            kolomTeks: kolom - kolomFoto,
            judulSampulMaks: Math.min(8, 8 * (baris - 1) - barisKaki),
            barisDek: Math.min(6, Math.floor((8 * baris - barisKaki - 16.5) / 1.25)),
        };
    },

    get gayaPanggung() {
        const k = this.kisi;

        return {
            '--kolom': k.kolom,
            '--baris': k.baris,
            '--kolom-foto': k.kolomFoto,
            '--kolom-teks': k.kolomTeks,
            '--judul-sampul-maks': k.judulSampulMaks,
            '--dek-baris': Math.max(1, k.barisDek),
        };
    },

    get kalibrasi() {
        return this.kalibrasiLokal ?? Boolean(this.p.garis_kalibrasi);
    },

    /** Garis dan label kalibrasi selalu mengikuti susunan panel sebenarnya, bukan kisi maya. */
    get panelKalibrasi() {
        const kolom = Math.max(1, Number(this.p.panel_kolom) || 4);
        const baris = Math.max(1, Number(this.p.panel_baris) || 3);
        const label = [];

        for (let b = 0; b < baris; b++) {
            for (let k = 0; k < kolom; k++) {
                label.push({ kunci: `${b}-${k}`, teks: `Panel ${b + 1}.${k + 1}`, kiri: (k / kolom) * 100, atas: (b / baris) * 100 });
            }
        }

        return {
            tegak: Array.from({ length: kolom - 1 }, (_, i) => ((i + 1) / kolom) * 100),
            datar: Array.from({ length: baris - 1 }, (_, i) => ((i + 1) / baris) * 100),
            label,
            ukuran: `${kolom} × ${baris} panel`,
        };
    },

    get nomor() {
        return this.posisi >= 0 ? this.posisi + 1 : Math.min(this.posisiTerakhir + 1, this.jumlah);
    },

    get berikut() {
        if (!this.jumlah) {
            return null;
        }

        return this.data.berita[this.indeksBerikut()] ?? null;
    },

    get foto() {
        return (this.tayang?.foto ?? []).filter((alamat) => !this.gambarGagal[alamat]);
    },

    get adaSampul() {
        return Boolean(this.tayang?.sampul) && !this.gambarGagal[this.tayang.sampul];
    },

    /** Latar duotone di belakang poster: foto dokumentasi pertama, atau poster itu sendiri. */
    get latar() {
        return this.foto[0] ?? (this.adaSampul ? this.tayang.sampul : null);
    },

    /** Poster tetap tampil saat membaca bila berita tidak punya foto dokumentasi. */
    get tampilPoster() {
        return this.adaSampul && (this.fase === 'sampul' || this.foto.length === 0);
    },

    get baru() {
        return this.tayang ? this.sekarang - Date.parse(this.tayang.terbit) < BATAS_BARU_MS : false;
    },

    get diperbaruiTeks() {
        if (!this.data.diperbarui) {
            return null;
        }

        const waktu = new Date(this.data.diperbarui);
        const lama = this.sekarang - waktu.getTime() > 20 * 60 * 60 * 1000;

        return lama ? `${formatTanggalPendek.format(waktu)} ${jam(waktu)}` : jam(waktu);
    },

    get adaIsi() {
        return (this.tayang?.jumlah_kata ?? 0) >= 5;
    },

    /* ---------- Alur tayangan ---------- */

    /**
     * Menyiapkan berita ke-`indeks`: fase sampul dan ukuran judul, lalu menjadwalkan fase baca.
     */
    async mulaiBerita(indeks, transisi = true) {
        this.hentikanTimer();
        const sesi = ++this.sesi;
        const berita = this.data.berita[indeks];

        if (!berita) {
            this.hentikanGulir();
            this.tayang = null;
            this.posisi = -1;
            this.segmen = [];
            return;
        }

        await this.denganTransisi(transisi ? 'polos' : null, async () => {
            this.tayang = berita;
            this.putaran++;
            this.posisi = indeks;
            this.posisiTerakhir = indeks;
            this.sisipan = this.sisipan === berita.id ? null : this.sisipan;
            this.fase = 'sampul';
            this.langkah = 0;
            this.fotoAktif = 0;
            this.hentikanGulir();
            this.dek = this.kalimatPembuka(berita.isi_html);
            await this.$nextTick();
            this.pasJudul(JUDUL_SAMPUL);

            // Lama baca diukur ulang setelah tata letak fase baca jadi; perkiraan ini hanya untuk segmen kaki.
            const sampul = { detik: Number(this.p.durasi_sampul_detik) || 8 };
            this.segmen = this.adaIsi ? [sampul, { detik: this.lamaBaca() + JEDA_AWAL_DETIK + JEDA_AKHIR_DETIK }] : [sampul];
        });

        if (sesi !== this.sesi) {
            return;
        }

        this.pramuat(this.berikut);
        this.jadwalkan(this.segmen[0].detik * 1000, () => this.keBaca());
    },

    async keBaca() {
        if (!this.adaIsi) {
            return this.selesaiBerita();
        }

        const sesi = this.sesi;
        let rencana;

        await this.denganTransisi('judul', async () => {
            this.fase = 'baca';
            await this.$nextTick();
            this.pasJudul(JUDUL_BACA);
            this.munculkanBaris();
            rencana = this.rencanaGulir();
            this.segmen = [this.segmen[0], { detik: rencana.total }];
            this.langkah = 1;
        });

        if (sesi !== this.sesi) {
            return;
        }

        this.putarFoto();
        this.mulaiGulir(rencana);
        this.jadwalkan(rencana.total * 1000, () => this.selesaiBerita());
    },

    /** Batas antarberita: titik memuat ulang setelah aset diperbarui atau ada galat. */
    async selesaiBerita() {
        this.hentikanTimer();

        if (this.perluMuatUlang) {
            if (await this.cobaMuatUlang()) {
                return;
            }
        }

        await this.mulaiBerita(this.indeksBerikut());
    },

    indeksBerikut() {
        const daftar = this.data.berita;

        if (this.sisipan !== null) {
            const i = daftar.findIndex((b) => b.id === this.sisipan);

            if (i >= 0 && i !== this.posisi) {
                return i;
            }
        }

        if (this.posisi >= 0) {
            return (this.posisi + 1) % daftar.length;
        }

        return Math.min(this.posisiTerakhir, daftar.length - 1);
    },

    /* ---------- Pengukuran ---------- */

    /** Memilih ukuran judul terbesar yang muat di ruangnya. */
    pasJudul(pilihan) {
        const judul = this.$refs.judul;

        if (!judul) {
            return;
        }

        judul.classList.remove('terpotong');

        for (const [ukuran, baris] of pilihan) {
            judul.style.setProperty('--judul-ukuran', ukuran);
            judul.style.setProperty('--judul-baris', baris);

            if (judul.scrollHeight <= judul.clientHeight + 1) {
                return;
            }
        }

        // Ukuran terkecil pun tidak muat: potong di baris utuh terakhir dengan elipsis.
        const tinggiBaris = parseFloat(getComputedStyle(judul).lineHeight) || 1;
        judul.style.setProperty('--judul-maks-baris', Math.max(1, Math.floor((judul.clientHeight + 1) / tinggiBaris)));
        judul.classList.add('terpotong');
    },

    /** Lama membaca seluruh isi pada kecepatan baca dari admin, dibatasi lama paling singkat dan paling lama. */
    lamaBaca() {
        const kpm = Number(this.p.kecepatan_baca_kpm) || 250;
        const min = Number(this.p.gulir_min_detik) || 20;
        const maks = Math.max(min, Number(this.p.gulir_maks_detik) || 240);

        return Math.round(batasi(((this.tayang?.jumlah_kata ?? 0) / kpm) * 60, min, maks));
    },

    /**
     * Rencana fase baca. Isi diam sebentar supaya baris pertama terbaca, bergulir rata sepanjang lama baca,
     * lalu diam lagi di baris terakhir. Isi yang muat di jendela tidak bergulir.
     *
     * @returns {{jarak: number, jedaAwal: number, gulir: number, jedaAkhir: number, total: number}}
     */
    rencanaGulir() {
        const isi = this.$refs.isi;
        const jendela = isi?.parentElement;
        const baca = this.lamaBaca();
        const jarak = isi && jendela ? Math.max(0, Math.ceil(isi.offsetHeight - jendela.clientHeight)) : 0;

        if (jarak < 2) {
            return { jarak: 0, jedaAwal: 0, gulir: 0, jedaAkhir: baca, total: baca };
        }

        return {
            jarak,
            jedaAwal: JEDA_AWAL_DETIK,
            gulir: baca,
            jedaAkhir: JEDA_AKHIR_DETIK,
            total: JEDA_AWAL_DETIK + baca + JEDA_AKHIR_DETIK,
        };
    },

    /**
     * Memecah kata yang terlihat di jendela isi menjadi span, mengelompokkannya per baris menurut posisinya,
     * lalu memunculkan baris satu per satu dari atas. Dengan gerak dikurangi, isi cukup memudar (layar.css).
     */
    munculkanBaris() {
        const isi = this.$refs.isi;
        const jendela = isi?.parentElement;

        if (!isi || !jendela || geraknyaDikurangi()) {
            return;
        }

        // Berita yang sama bisa tayang ulang tanpa x-html menulis ulang isinya: lepas dulu pecahan lama.
        for (const span of isi.querySelectorAll('span.kata')) {
            span.replaceWith(span.textContent);
        }

        isi.normalize();

        const atas = isi.getBoundingClientRect().top;
        const batas = jendela.clientHeight;
        const tinggiBaris = parseFloat(getComputedStyle(isi).lineHeight) || 40;
        const rentang = document.createRange();
        const penjelajah = document.createTreeWalker(isi, NodeFilter.SHOW_TEXT);
        const simpulTeks = [];

        while (penjelajah.nextNode()) {
            const simpul = penjelajah.currentNode;

            if (!simpul.nodeValue.trim()) {
                continue;
            }

            rentang.selectNodeContents(simpul);

            if (rentang.getBoundingClientRect().top - atas > batas) {
                break;
            }

            simpulTeks.push(simpul);
        }

        const kata = [];

        for (const simpul of simpulTeks) {
            const pecahan = document.createDocumentFragment();

            for (const bagian of simpul.nodeValue.split(/(\s+)/)) {
                if (!bagian) {
                    continue;
                }

                if (!bagian.trim()) {
                    pecahan.append(bagian);
                    continue;
                }

                const span = document.createElement('span');
                span.className = 'kata';
                span.textContent = bagian;
                pecahan.append(span);
                kata.push(span);
            }

            simpul.replaceWith(pecahan);
        }

        let baris = -1;
        let atasBaris = -Infinity;

        for (const span of kata) {
            const y = span.getBoundingClientRect().top - atas;

            if (y > batas) {
                break;
            }

            if (y > atasBaris + tinggiBaris / 2) {
                baris++;
                atasBaris = y;
            }

            span.animate([{ opacity: 0, top: `${tinggiBaris * BARIS_NAIK}px` }, { opacity: 1, top: '0px' }], {
                duration: BARIS_DURASI_MS,
                delay: BARIS_MULAI_MS + baris * BARIS_BERUNTUN_MS,
                easing: EASE_LAYAR,
                fill: 'backwards',
            });
        }
    },

    kalimatPembuka(html) {
        const wadah = document.createElement('div');
        wadah.innerHTML = html ?? '';
        const paragraf = [...wadah.querySelectorAll('p')].map((p) => p.textContent.trim()).find((t) => t.length > 40) ?? '';

        // Dateline seperti "Kendari, kendarikota.go.id – " atau "KENDARI – " tidak perlu di dek.
        const tanpaDateline = paragraf.replace(/^kendari\b[^–—]{0,50}?\s[–—-]\s+/i, '');

        return tanpaDateline.charAt(0).toUpperCase() + tanpaDateline.slice(1);
    },

    /* ---------- Transisi ---------- */

    /**
     * Menjalankan perubahan DOM di dalam View Transition. 'judul': judul dan meta berpindah tempat (FLIP);
     * 'polos': seluruh layar larut ke berita berikutnya.
     */
    async denganTransisi(jenis, ubah) {
        const akar = document.documentElement;

        if (!jenis || !document.startViewTransition || document.visibilityState === 'hidden') {
            await ubah();
            return;
        }

        if (jenis === 'judul') {
            const lama = Number(this.$refs.judul?.style.getPropertyValue('--judul-ukuran')) || 1.5;
            const transisi = (this.transisi = document.startViewTransition(async () => {
                await ubah();
                const baru = Number(this.$refs.judul?.style.getPropertyValue('--judul-ukuran')) || lama;
                akar.style.setProperty('--skala-judul', (baru / lama).toFixed(3));
            }));

            await transisi.updateCallbackDone.catch(() => {});
            return;
        }

        this.transisiPolos++;
        akar.classList.add('vt-polos');
        const transisi = (this.transisi = document.startViewTransition(ubah));
        transisi.finished
            .catch(() => {})
            .finally(() => {
                if (--this.transisiPolos === 0) {
                    akar.classList.remove('vt-polos');
                }
            });

        await transisi.updateCallbackDone.catch(() => {});
    },

    /**
     * Gulir isi dengan Web Animations: rata di tengah, percepatan kuadrat di awal dan akhir sehingga tidak
     * menyentak. Dengan gerak dikurangi, isi melompat per sekitar tiga perempat jendela (dua baris lama tetap
     * terlihat) dan setiap layar mendapat waktu baca yang sama sepanjang fase baca.
     */
    mulaiGulir({ jarak, jedaAwal, gulir, jedaAkhir }) {
        this.hentikanGulir();
        const isi = this.$refs.isi;

        if (!isi || jarak <= 0 || gulir <= 0) {
            return;
        }

        if (geraknyaDikurangi()) {
            const jendela = isi.parentElement.clientHeight;
            const baris = parseFloat(getComputedStyle(isi).lineHeight) || 40;
            const lompatan = Math.max(1, Math.ceil(jarak / Math.max(baris, jendela * 0.75 - baris * 2)));

            this.animasiGulir = isi.animate([{ transform: 'translateY(0)' }, { transform: `translateY(${-jarak}px)` }], {
                duration: (jedaAwal + gulir + jedaAkhir) * 1000,
                easing: `steps(${lompatan + 1}, jump-none)`,
                fill: 'forwards',
            });
        } else {
            const waktu = { duration: gulir * 1000, delay: jedaAwal * 1000, fill: 'forwards' };
            const landai = Math.min(LANDAI_DETIK, gulir / 4) / gulir;
            const awalRata = (jarak * landai) / (2 * (1 - landai));

            this.animasiGulir = isi.animate(
                [
                    { offset: 0, transform: 'translateY(0)', easing: MASUK_KUADRAT },
                    { offset: landai, transform: `translateY(${-awalRata}px)`, easing: 'linear' },
                    { offset: 1 - landai, transform: `translateY(${-(jarak - awalRata)}px)`, easing: KELUAR_KUADRAT },
                    { offset: 1, transform: `translateY(${-jarak}px)` },
                ],
                waktu,
            );
        }

        if (this.jeda) {
            this.animasiGulir.pause();
        }
    },

    hentikanGulir() {
        this.animasiGulir?.cancel();
        this.animasiGulir = null;
    },

    putarFoto() {
        clearInterval(this.timerFoto);

        if (this.foto.length < 2) {
            return;
        }

        const detik = Math.max(3, Number(this.p.ganti_foto_detik) || 8);
        this.timerFoto = setInterval(() => {
            if (!this.jeda && this.fase === 'baca') {
                this.fotoAktif = (this.fotoAktif + 1) % this.foto.length;
            }
        }, detik * 1000);
    },

    gambarRusak(alamat) {
        this.gambarGagal = { ...this.gambarGagal, [alamat]: true };

        if (this.fotoAktif >= this.foto.length) {
            this.fotoAktif = 0;
        }
    },

    pramuat(berita) {
        if (!berita) {
            return;
        }

        for (const alamat of [berita.sampul, ...berita.foto].filter(Boolean)) {
            const gambar = new Image();
            gambar.decoding = 'async';
            gambar.src = alamat;
        }
    },

    /* ---------- Timer (bisa dijeda) ---------- */

    jadwalkan(ms, fungsi) {
        clearTimeout(this.timer);
        this.detak = Date.now();
        this.timerFungsi = fungsi;
        this.timerSisa = ms;
        this.timerMulai = performance.now();

        if (!this.jeda) {
            this.timer = setTimeout(() => this.jalankanTimer(), ms);
        }
    },

    jalankanTimer() {
        const fungsi = this.timerFungsi;
        this.timerFungsi = null;
        fungsi?.();
    },

    hentikanTimer() {
        clearTimeout(this.timer);
        clearInterval(this.timerFoto);
        this.timerFungsi = null;
    },

    alihJeda() {
        if (this.jeda) {
            this.jeda = false;
            this.timerMulai = performance.now();
            this.detak = Date.now();

            if (this.timerFungsi) {
                this.timer = setTimeout(() => this.jalankanTimer(), this.timerSisa);
            }

            this.animasiGulir?.play();

            return;
        }

        this.jeda = true;
        clearTimeout(this.timer);
        this.animasiGulir?.pause();
        this.timerSisa = Math.max(0, this.timerSisa - (performance.now() - this.timerMulai));
    },

    /** Lompat ke langkah berikut (operator menekan →): dari sampul ke isi, dari isi ke berita berikut. */
    lompat() {
        if (!this.tayang) {
            return;
        }

        if (this.jeda) {
            this.alihJeda();
        }

        clearTimeout(this.timer);
        this.timerFungsi = null;

        if (this.fase === 'sampul') {
            this.keBaca();
        } else {
            this.selesaiBerita();
        }
    },

    mundur() {
        if (!this.jumlah) {
            return;
        }

        if (this.jeda) {
            this.alihJeda();
        }

        const indeks = this.fase === 'baca' && this.posisi >= 0 ? this.posisi : (Math.max(this.posisi, 0) - 1 + this.jumlah) % this.jumlah;
        this.mulaiBerita(indeks);
    },

    /* ---------- Data ---------- */

    async periksaPembaruan() {
        let ringkas;

        try {
            ringkas = await ambilJson('/api/layar/versi');
        } catch {
            return;
        }

        if (ringkas.build !== this.buildAwal && ringkas.build !== 'dev' && this.buildAwal !== 'dev') {
            this.perluMuatUlang = true;
        }

        this.data.diperbarui = ringkas.diperbarui;

        if (ringkas.versi === this.data.versi) {
            return;
        }

        try {
            this.terapkanData(await ambilJson('/api/layar'));
        } catch {
            // Server sedang tidak terjangkau: tetap memutar data yang ada.
        }
    },

    /**
     * Pemeriksaan ringan untuk muat ulang: perintah "Muat ulang layar" dari admin (cadangan darurat, jadi langsung
     * tanpa menunggu berita selesai), dan cadangan muat ulang terjadwal bila server sempat tak terjangkau pukul
     * 06.00/18.00 atau pewaktunya meleset. Server baru saja menjawab, jadi aman untuk memuat ulang.
     */
    async periksaPerintah() {
        let perintah;

        try {
            perintah = await ambilJson(ALAMAT_PERINTAH);
        } catch {
            return;
        }

        if (perintah.muat_ulang !== this.muatUlangAwal || Date.now() >= this.muatUlangPada) {
            window.location.reload();
        }
    },

    /**
     * Data baru langsung dipakai untuk penghitung, kalibrasi, dan berita berikut. Berita yang sedang tayang
     * tetap tayang sampai selesai, kecuali sudah tidak ada di daftar (disembunyikan atau keluar dari N terbaru).
     */
    terapkanData(baru) {
        const lama = this.data;
        const idLama = new Set(lama.berita.map((b) => b.id));
        const beritaBaru = baru.berita.find((b) => !idLama.has(b.id));
        const kunciKisi = ['panel_kolom', 'panel_baris', 'tanpa_bezel'];
        const kisiBerubah = kunciKisi.some((k) => lama.pengaturan[k] !== baru.pengaturan[k]);

        this.data = baru;

        if (lama.berita.length && beritaBaru) {
            this.sisipan = beritaBaru.id;
        }

        if (!this.tayang) {
            if (baru.berita.length) {
                this.mulaiBerita(0, false);
            }

            return;
        }

        this.posisi = baru.berita.findIndex((b) => b.id === this.tayang.id);

        if (this.posisi < 0 || kisiBerubah) {
            this.mulaiBerita(this.posisi < 0 ? Math.min(this.posisiTerakhir, baru.berita.length - 1) : this.posisi, this.posisi < 0);
        }
    },

    /* ---------- Ketahanan ---------- */

    /** Memuat ulang hanya bila server menjawab, supaya wall tidak berakhir di halaman galat peramban. */
    async cobaMuatUlang() {
        try {
            await ambilJson('/api/layar/versi');
        } catch {
            return false;
        }

        window.location.reload();

        return true;
    },

    /** Muat ulang tepat pukul 06.00 dan 18.00 WITA, tanpa menunggu berita yang sedang tayang selesai. */
    pasangMuatUlangTerjadwal() {
        setTimeout(() => {
            if (Date.now() < this.muatUlangPada) {
                this.pasangMuatUlangTerjadwal();

                return;
            }

            this.cobaMuatUlang();
        }, Math.max(this.muatUlangPada - Date.now(), 0));
    },

    awasiMesin() {
        if (this.jeda || !this.tayang) {
            return;
        }

        const langkahTerlama = Math.max(
            Number(this.p.durasi_sampul_detik) || 8,
            (Number(this.p.gulir_maks_detik) || 240) + JEDA_AWAL_DETIK + JEDA_AKHIR_DETIK,
        );

        if (Date.now() - this.detak > (langkahTerlama + 120) * 1000) {
            this.cobaMuatUlang().then((dimuat) => {
                if (!dimuat) {
                    this.mulaiBerita(this.indeksBerikut(), false);
                }
            });
        }
    },

    pasangPengaman() {
        const tandai = () => {
            this.perluMuatUlang = true;
        };

        window.addEventListener('error', tandai);
        window.addEventListener('unhandledrejection', tandai);
    },

    /**
     * Rekam video dari Beranda admin (hanya di pratinjau, dan hanya dari halaman induk yang seasal). 'siapkan-rekam':
     * putar ulang dari awal berita pertama dan tahan di sana, lalu jawab 'siap-rekam'. 'mulai-rekam': lepas tahanan
     * tepat saat perekam mulai, sehingga video selalu dibuka dari awal berita pertama dengan sampul berdurasi penuh.
     * Perintah siapkan diulang Beranda sampai dijawab, jadi id yang sama hanya dikerjakan sekali.
     */
    pasangPerintahRekam() {
        if (!DI_PRATINJAU) {
            return;
        }

        let idTerakhir = null;

        window.addEventListener('message', async (e) => {
            if (e.origin !== window.location.origin || e.source !== window.parent || !this.siap) {
                return;
            }

            const { perintah, id } = e.data ?? {};

            if (perintah === 'siapkan-rekam' && id && id !== idTerakhir) {
                idTerakhir = id;
                await this.siapkanRekam();
                window.parent.postMessage({ perintah: 'siap-rekam', id }, window.location.origin);
            } else if (perintah === 'mulai-rekam') {
                this.lepasTahananRekam();
            }
        });
    },

    /** Berita pertama, fase sampul, timer dan bilah kemajuan ditahan di nol, gambarnya sudah siap tampil. */
    async siapkanRekam() {
        this.transisi?.skipTransition();

        if (!this.jeda) {
            this.alihJeda();
        }

        clearTimeout(this.tahanRekam);
        this.tahanRekam = setTimeout(() => this.lepasTahananRekam(), TAHAN_REKAM_MS);
        this.sisipan = null;
        await this.mulaiBerita(0, false);
        await this.$nextTick();

        const gambar = [...document.querySelectorAll('.media .latar img, .media .poster img')].filter((img) => img.src);
        await Promise.race([
            Promise.allSettled(gambar.map((img) => img.decode())),
            new Promise((selesai) => setTimeout(selesai, 3000)),
        ]);
        await new Promise((selesai) => requestAnimationFrame(() => requestAnimationFrame(selesai)));
    },

    lepasTahananRekam() {
        if (!this.tahanRekam) {
            return;
        }

        clearTimeout(this.tahanRekam);
        this.tahanRekam = null;

        if (this.jeda) {
            this.alihJeda();
        }
    },

    pasangTombol() {
        window.addEventListener('keydown', (e) => {
            if (e.ctrlKey || e.altKey || e.metaKey) {
                return;
            }

            const aksi = {
                ArrowRight: () => this.lompat(),
                ArrowLeft: () => this.mundur(),
                ' ': () => this.alihJeda(),
                g: () => (this.kalibrasiLokal = !this.kalibrasi),
                G: () => (this.kalibrasiLokal = !this.kalibrasi),
            }[e.key];

            if (aksi) {
                e.preventDefault();
                aksi();
            }
        });
    },

    /**
     * Kursor tampil begitu mouse dipakai dan hilang lagi setelah beberapa detik diam. Posisi dibandingkan
     * supaya mousemove buatan peramban (misalnya setelah tata letak berubah) tidak memunculkan kursor.
     */
    pasangKursor() {
        let waktuHabis;
        let posisiTerakhir = null;

        const tampilkan = () => {
            this.kursorTampil = true;
            clearTimeout(waktuHabis);
            waktuHabis = setTimeout(() => (this.kursorTampil = false), KURSOR_DIAM_MS);
        };

        window.addEventListener('mousemove', (e) => {
            const posisi = `${e.screenX},${e.screenY}`;

            if (posisi !== posisiTerakhir) {
                posisiTerakhir = posisi;
                tampilkan();
            }
        });
        window.addEventListener('mousedown', tampilkan);
        window.addEventListener('wheel', tampilkan, { passive: true });
    },

    /** Tanggal, penanda BARU, dan "Diperbarui" cukup diperbarui tiap menit; detik diurus komponen jamDetik. */
    jalankanJam() {
        const perbarui = () => {
            const kini = new Date();
            this.sekarang = kini.getTime();
            this.tanggalSekarang = formatTanggal.format(kini);
        };

        perbarui();
        setTimeout(
            () => {
                perbarui();
                setInterval(perbarui, 60_000);
            },
            60_000 - (Date.now() % 60_000) + 50,
        );
    },

    async jagaLayarMenyala() {
        const minta = async () => {
            try {
                await navigator.wakeLock?.request('screen');
            } catch {
                // Tidak tersedia di konteks tidak aman (http ke IP LAN); pengaturan daya PC wall yang berlaku.
            }
        };

        await minta();
        document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && minta());
    },
}));

/**
 * Jam HH.MM.SS WITA di pita kepala. Tiap angka punya slot sendiri seperti penghitung mekanis: angka lama
 * naik keluar, angka baru naik masuk dari bawah dengan sedikit kabur gerak. Angka yang berganti bersamaan
 * (09.59.59 ke 10.00.00) bergulir berurutan dari kanan, seperti bawaan pada odometer.
 */
Alpine.data('jamDetik', () => ({
    nilai: '',
    slot: [],
    timer: null,

    init() {
        this.nilai = this.angkaSekarang();
        this.$el.replaceChildren();

        [...this.nilai].forEach((angka, i) => {
            if (i === 2 || i === 4) {
                const pemisah = document.createElement('span');
                pemisah.className = i === 4 ? 'pemisah detik' : 'pemisah';
                pemisah.textContent = '.';
                this.$el.append(pemisah);
            }

            const slot = document.createElement('span');
            slot.className = i >= 4 ? 'slot detik' : 'slot';
            slot.append(this.buatAngka(angka));
            this.$el.append(slot);
            this.slot.push(slot);
        });

        this.jadwalkanDetak();
    },

    destroy() {
        clearTimeout(this.timer);
    },

    /** @returns {string} enam angka HHMMSS */
    angkaSekarang() {
        return formatJamDetik.format(new Date()).replace(/\D/g, '');
    },

    buatAngka(angka) {
        const elemen = document.createElement('span');
        elemen.className = 'angka';
        elemen.textContent = angka;

        return elemen;
    },

    /** Berdetak tepat setelah pergantian detik, dihitung ulang tiap kali supaya tidak bergeser. */
    jadwalkanDetak() {
        this.timer = setTimeout(() => this.detak(), 1000 - (Date.now() % 1000) + 10);
    },

    detak() {
        const baru = this.angkaSekarang();
        const berubah = [];

        for (let i = baru.length - 1; i >= 0; i--) {
            if (baru[i] !== this.nilai[i]) {
                berubah.push(i);
            }
        }

        berubah.forEach((i, urutan) => this.gantiAngka(this.slot[i], baru[i], urutan * DETAK_BERUNTUN_MS));
        this.nilai = baru;
        this.jadwalkanDetak();
    },

    gantiAngka(slot, angka, tunda) {
        // Sisa animasi yang belum selesai (misalnya saat tab tersembunyi) dibuang dulu.
        while (slot.children.length > 1) {
            slot.firstElementChild.remove();
        }

        const lama = slot.firstElementChild;
        const baru = this.buatAngka(angka);
        slot.append(baru);

        if (!lama || document.visibilityState === 'hidden') {
            lama?.remove();
            return;
        }

        // Gerak dikurangi: tanpa perpindahan; angka lama pudar dulu, baru angka baru muncul, supaya dua angka
        // tidak pernah bertumpuk dan terbaca sebagai angka lain.
        if (geraknyaDikurangi()) {
            lama.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 120, delay: tunda, fill: 'forwards' }).finished.then(
                () => lama.remove(),
                () => {},
            );
            baru.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 180, delay: tunda + 120, fill: 'backwards' });
            return;
        }

        // Angka lama dan baru seperti dua angka bersebelahan di satu drum: naik bersama sejauh satu jarak
        // angka dengan percepatan yang sama, jadi keduanya tidak pernah bertumpuk.
        const gerak = { duration: DETAK_GULIR_MS, delay: tunda, easing: DETAK_EASING };

        lama.animate(
            [
                { transform: 'translateY(0)', filter: 'blur(0)' },
                { transform: `translateY(-${JARAK_ANGKA})`, filter: 'blur(0.06em)' },
            ],
            { ...gerak, fill: 'forwards' },
        ).finished.then(
            () => lama.remove(),
            () => {},
        );

        baru.animate(
            [
                { transform: `translateY(${JARAK_ANGKA})`, filter: 'blur(0.06em)' },
                { transform: 'translateY(0)', filter: 'blur(0)' },
            ],
            { ...gerak, fill: 'backwards' },
        );
    },
}));

window.Alpine = Alpine;
Alpine.start();
