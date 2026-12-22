/**
 * Skrip panel admin. Alpine dibawa Livewire dan baru dinyalakan saat DOMContentLoaded, sedangkan modul ini
 * sudah berjalan sebelumnya, jadi pendaftaran lewat `alpine:init` selalu sempat.
 */

/**
 * Rekam video pratinjau layar: merekam tab ini lewat getDisplayMedia, dipotong tepat ke kotak pratinjau
 * (Region Capture), selama durasi pilihan admin (DURASI_MIN sampai DURASI_MAKS detik), menjadi MP4 yang langsung
 * diunduh untuk dikirim.
 *
 * Tangkapan tab Chrome hanya mengirim gambar saat isi tab berubah, jadi laju gambarnya naik-turun dan bisa jauh di
 * bawah 30 fps saat sampul berita diam. Supaya video selalu FPS gambar per detik, tangkapan diputar di <video>,
 * digambar ulang ke <canvas> tepat setiap 1/FPS detik, lalu canvas itulah yang direkam.
 *
 * Peramban hanya merekam yang terlihat, jadi kotak pratinjau digulir ke tengah layar lalu halaman dikunci dari
 * gulir selama merekam.
 *
 * Video selalu dibuka dari awal berita pertama: sebelum perekam mulai, pratinjau diminta memutar ulang dari berita
 * pertama dan menahannya di awal sampul (lewat postMessage ke iframe, lihat pasangPerintahRekam di layar.js). Perekam
 * baru mulai setelah pratinjau menjawab siap, lalu tahanan dilepas, sehingga sampul berita pertama terekam penuh.
 *
 * Kursor tidak ikut terekam: tangkapan diminta tanpa kursor (`cursor: 'never'`), dan karena Chrome belum tentu
 * menurutinya, kursor juga disembunyikan di seluruh halaman selama merekam (kelas `merekam-pratinjau`). Tidak ada
 * yang perlu diklik selama merekam; kursor kembali begitu perekaman selesai atau batal.
 *
 * Syarat peramban: konteks aman (HTTPS atau localhost), Chrome/Edge desktop yang mendukung CropTarget, dan
 * MediaRecorder yang bisa menulis MP4.
 */
const DURASI_MIN = 20;
const DURASI_MAKS = 60;
const KUNCI_DURASI = 'rekam-pratinjau-durasi';
const FPS = 30;
const JARAK_GAMBAR_MS = 1000 / FPS;
/** Lebar video paling besar: cukup tajam untuk WhatsApp, dan ringan dienkode komputer kantor. */
const LEBAR_MAKS = 1920;
const LAJU_BIT = 1_600_000;
/** Perintah siapkan diulang sampai pratinjau menjawab (pratinjau yang baru dimuat belum tentu sudah mendengar). */
const ULANG_PERINTAH_MS = 500;
const BATAS_PRATINJAU_MS = 15_000;
/** Jeda antara pratinjau siap dan perekam mulai, supaya gambar berita pertama sudah sampai di tangkapan tab. */
const JEDA_TANGKAPAN_MS = 300;
const JENIS_MP4 = ['video/mp4;codecs=avc1.640028', 'video/mp4;codecs=avc1.4d0028', 'video/mp4;codecs=avc1', 'video/mp4'];

function jenisMp4() {
    if (typeof MediaRecorder === 'undefined') {
        return null;
    }

    return JENIS_MP4.find((jenis) => MediaRecorder.isTypeSupported(jenis)) ?? null;
}

function stempelWita() {
    const bagian = Object.fromEntries(
        new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Makassar', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
        }).formatToParts(new Date()).map((b) => [b.type, b.value]),
    );

    return `${bagian.year}-${bagian.month}-${bagian.day}-${bagian.hour}${bagian.minute}`;
}

/** Ukuran sisi video harus genap untuk H.264. */
function genap(piksel) {
    return Math.max(2, Math.round(piksel / 2) * 2);
}

function durasiValid(detik) {
    return Number.isInteger(detik) && detik >= DURASI_MIN && detik <= DURASI_MAKS;
}

/** Durasi pilihan terakhir di peramban ini; bawaan DURASI_MIN. */
function durasiTersimpan() {
    try {
        const detik = Number(localStorage.getItem(KUNCI_DURASI));

        return durasiValid(detik) ? detik : DURASI_MIN;
    } catch {
        return DURASI_MIN;
    }
}

const tunggu = (ms) => new Promise((selesai) => setTimeout(selesai, ms));

function kirimKePratinjau(iframe, pesan) {
    iframe?.contentWindow?.postMessage(pesan, window.location.origin);
}

/** Meminta pratinjau kembali ke awal berita pertama dan menahannya di sana; selesai saat pratinjau menjawab siap. */
function siapkanPratinjau(iframe) {
    const id = `${Date.now()}-${Math.random()}`;
    let ulang;
    let batas;

    return new Promise((selesai, gagal) => {
        const dengar = (e) => {
            if (e.origin === window.location.origin && e.source === iframe.contentWindow && e.data?.perintah === 'siap-rekam' && e.data.id === id) {
                bersihkan();
                selesai();
            }
        };
        const bersihkan = () => {
            clearInterval(ulang);
            clearTimeout(batas);
            window.removeEventListener('message', dengar);
        };
        const kirim = () => kirimKePratinjau(iframe, { perintah: 'siapkan-rekam', id });

        window.addEventListener('message', dengar);
        ulang = setInterval(kirim, ULANG_PERINTAH_MS);
        batas = setTimeout(() => {
            bersihkan();
            gagal(new Error('Pratinjau tidak menjawab.'));
        }, BATAS_PRATINJAU_MS);
        kirim();
    });
}

function rekamPratinjau() {
    return {
        durasi: DURASI_MIN,
        durasiRekaman: DURASI_MIN,
        didukung: false,
        alasan: '',
        keadaan: 'siap',
        sisa: DURASI_MIN,
        pesan: '',
        tautan: null,
        namaBerkas: '',
        aliran: null,
        pewaktu: null,
        bingkaiAnimasi: null,

        init() {
            this.durasi = durasiTersimpan();
            this.$watch('durasi', (detik) => {
                try {
                    localStorage.setItem(KUNCI_DURASI, String(detik));
                } catch {
                    // Penyimpanan peramban dimatikan: pilihan hanya berlaku sampai halaman ditutup.
                }
            });

            if (!window.isSecureContext) {
                this.alasan = 'Rekam video hanya bisa bila admin dibuka lewat HTTPS. Alamat http biasa diblokir peramban.';
            } else if (!navigator.mediaDevices?.getDisplayMedia || !('CropTarget' in window)) {
                this.alasan = 'Rekam video hanya bisa di Chrome atau Edge versi desktop.';
            } else if (!jenisMp4()) {
                this.alasan = 'Peramban ini belum bisa menyimpan MP4. Perbarui Chrome atau Edge ke versi terbaru.';
            }

            this.didukung = this.alasan === '';
        },

        destroy() {
            this.hentikanAliran();
            clearInterval(this.pewaktu);
        },

        get sibuk() {
            return this.keadaan !== 'siap';
        },

        async rekam() {
            if (!this.didukung || this.sibuk) {
                return;
            }

            this.pesan = '';
            this.keadaan = 'izin';

            try {
                // Tangkapan dua kali lebih rapat dari FPS, supaya setiap gambar yang direkam memakai isi terbaru.
                this.aliran = await navigator.mediaDevices.getDisplayMedia({
                    video: {
                        frameRate: { ideal: FPS * 2 },
                        width: { ideal: 3840 },
                        height: { ideal: 2160 },
                        cursor: 'never',
                    },
                    audio: false,
                    preferCurrentTab: true,
                    selfBrowserSurface: 'include',
                    surfaceSwitching: 'exclude',
                    systemAudio: 'exclude',
                });
            } catch {
                // Admin sendiri yang menutup dialog berbagi: tidak perlu pesan.
                this.batal();

                return;
            }

            const bingkai = document.getElementById('bingkai-pratinjau');
            bingkai.scrollIntoView({ block: 'center', behavior: 'instant' });
            document.documentElement.style.overflow = 'hidden';
            document.documentElement.classList.add('merekam-pratinjau');

            try {
                await this.aliran.getVideoTracks()[0].cropTo(await window.CropTarget.fromElement(bingkai));
            } catch {
                this.batal('Pilih "Tab ini" di dialog berbagi, supaya yang terekam hanya kotak pratinjau.');

                return;
            }

            try {
                await this.mulaiRekam();
            } catch {
                this.batal('Perekaman tidak bisa dimulai. Muat ulang halaman ini lalu coba lagi.');
            }
        },

        async mulaiRekam() {
            const durasi = durasiValid(this.durasi) ? this.durasi : DURASI_MIN;
            const jalurTab = this.aliran.getVideoTracks()[0];

            const sumber = document.createElement('video');
            sumber.muted = true;
            sumber.srcObject = this.aliran;
            await sumber.play();

            const skala = Math.min(1, LEBAR_MAKS / sumber.videoWidth);
            const kanvas = document.createElement('canvas');
            kanvas.width = genap(sumber.videoWidth * skala);
            kanvas.height = genap(sumber.videoHeight * skala);
            const konteks = kanvas.getContext('2d', { alpha: false });

            // captureStream(0): canvas hanya mengirim gambar saat requestFrame() dipanggil, tepat satu per giliran.
            const aliranKanvas = kanvas.captureStream(0);
            const jalurKanvas = aliranKanvas.getVideoTracks()[0];
            const potongan = [];
            const perekam = new MediaRecorder(aliranKanvas, { mimeType: jenisMp4(), videoBitsPerSecond: LAJU_BIT });

            // Giliran gambar mengikuti jam (setiap JARAK_GAMBAR_MS), bukan setiap putaran requestAnimationFrame,
            // supaya tetap FPS di layar 60 Hz maupun 144 Hz. Toleransi 2 ms menyerap goyangan waktu putaran.
            let giliranBerikut = performance.now();
            const gambar = (waktu) => {
                if (waktu >= giliranBerikut - 2) {
                    konteks.drawImage(sumber, 0, 0, kanvas.width, kanvas.height);
                    jalurKanvas.requestFrame();
                    giliranBerikut = Math.max(giliranBerikut + JARAK_GAMBAR_MS, waktu - JARAK_GAMBAR_MS);
                }

                this.bingkaiAnimasi = requestAnimationFrame(gambar);
            };

            const pratinjau = document.querySelector('#bingkai-pratinjau iframe');
            this.keadaan = 'menyiapkan';
            await siapkanPratinjau(pratinjau);
            await tunggu(JEDA_TANGKAPAN_MS);

            const mulai = Date.now();
            const selesaiPada = mulai + durasi * 1000;

            perekam.addEventListener('dataavailable', (e) => e.data.size && potongan.push(e.data));
            perekam.addEventListener('stop', () => {
                clearInterval(this.pewaktu);
                cancelAnimationFrame(this.bingkaiAnimasi);
                jalurKanvas.stop();
                sumber.srcObject = null;
                this.hentikanAliran();

                this.simpan(new Blob(potongan, { type: 'video/mp4' }));
            });

            // "Berhenti berbagi" dari bilah Chrome: simpan yang sudah terekam.
            jalurTab.addEventListener('ended', () => perekam.state === 'recording' && perekam.stop());

            this.durasiRekaman = durasi;
            this.sisa = durasi;
            this.keadaan = 'merekam';
            perekam.start(1000);
            gambar(performance.now());
            kirimKePratinjau(pratinjau, { perintah: 'mulai-rekam' });

            this.pewaktu = setInterval(() => {
                this.sisa = Math.max(0, Math.ceil((selesaiPada - Date.now()) / 1000));

                if (this.sisa === 0 && perekam.state === 'recording') {
                    perekam.stop();
                }
            }, 200);
        },

        /** Video langsung diunduh tanpa pesan; tautan "Unduh MP4 lagi" tetap tersedia. */
        simpan(berkas) {
            if (this.tautan) {
                URL.revokeObjectURL(this.tautan);
            }

            this.tautan = URL.createObjectURL(berkas);
            this.namaBerkas = `pratinjau-layar-${stempelWita()}.mp4`;
            this.keadaan = 'siap';

            this.$nextTick(() => this.$refs.unduh.click());
        },

        batal(pesan = '') {
            this.hentikanAliran();
            this.keadaan = 'siap';
            this.pesan = pesan;
        },

        hentikanAliran() {
            cancelAnimationFrame(this.bingkaiAnimasi);
            this.aliran?.getTracks().forEach((jalur) => jalur.stop());
            this.aliran = null;
            document.documentElement.style.overflow = '';
            document.documentElement.classList.remove('merekam-pratinjau');
            // Pratinjau yang masih ditahan (misalnya perekaman gagal dimulai) langsung berjalan lagi.
            kirimKePratinjau(document.querySelector('#bingkai-pratinjau iframe'), { perintah: 'mulai-rekam' });
        },
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('rekamPratinjau', rekamPratinjau);
});
