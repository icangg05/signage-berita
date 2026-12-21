/**
 * Skrip panel admin. Alpine dibawa Livewire dan baru dinyalakan saat DOMContentLoaded, sedangkan modul ini
 * sudah berjalan sebelumnya, jadi pendaftaran lewat `alpine:init` selalu sempat.
 */

/**
 * Rekam video pratinjau layar: merekam tab ini lewat getDisplayMedia, dipotong tepat ke kotak pratinjau
 * (Region Capture), selama DURASI_DETIK, menjadi MP4 yang langsung diunduh untuk dikirim.
 *
 * Peramban hanya merekam yang terlihat, jadi kotak pratinjau digulir ke tengah layar lalu halaman dikunci dari
 * gulir selama merekam.
 *
 * Syarat peramban: konteks aman (HTTPS atau localhost), Chrome/Edge desktop yang mendukung CropTarget, dan
 * MediaRecorder yang bisa menulis MP4.
 */
const DURASI_DETIK = 20;
const LAJU_BIT = 1_600_000;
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

function ukuranBerkas(bita) {
    return `${(bita / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} MB`;
}

function rekamPratinjau() {
    return {
        durasi: DURASI_DETIK,
        didukung: false,
        alasan: '',
        keadaan: 'siap',
        sisa: DURASI_DETIK,
        pesan: '',
        tautan: null,
        namaBerkas: '',
        ukuran: '',
        aliran: null,
        pewaktu: null,

        init() {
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
            return this.keadaan === 'izin' || this.keadaan === 'merekam';
        },

        async rekam() {
            if (!this.didukung || this.sibuk) {
                return;
            }

            this.pesan = '';
            this.keadaan = 'izin';

            try {
                this.aliran = await navigator.mediaDevices.getDisplayMedia({
                    video: { frameRate: 30, width: { ideal: 3840 }, height: { ideal: 2160 } },
                    audio: false,
                    preferCurrentTab: true,
                    selfBrowserSurface: 'include',
                    surfaceSwitching: 'exclude',
                    systemAudio: 'exclude',
                });
            } catch {
                this.batal('Perekaman dibatalkan.');

                return;
            }

            const bingkai = document.getElementById('bingkai-pratinjau');
            bingkai.scrollIntoView({ block: 'center', behavior: 'instant' });
            document.documentElement.style.overflow = 'hidden';

            try {
                await this.aliran.getVideoTracks()[0].cropTo(await window.CropTarget.fromElement(bingkai));
            } catch {
                this.batal('Pilih "Tab ini" di dialog berbagi, supaya yang terekam hanya kotak pratinjau.');

                return;
            }

            this.mulaiRekam();
        },

        mulaiRekam() {
            const potongan = [];
            const perekam = new MediaRecorder(this.aliran, { mimeType: jenisMp4(), videoBitsPerSecond: LAJU_BIT });
            const mulai = Date.now();
            const selesaiPada = mulai + DURASI_DETIK * 1000;

            perekam.addEventListener('dataavailable', (e) => e.data.size && potongan.push(e.data));
            perekam.addEventListener('stop', () => {
                clearInterval(this.pewaktu);
                this.hentikanAliran();

                const detik = Math.round((Date.now() - mulai) / 1000);
                this.simpan(new Blob(potongan, { type: 'video/mp4' }), detik);
            });

            // "Berhenti berbagi" dari bilah Chrome: simpan yang sudah terekam.
            this.aliran.getVideoTracks()[0].addEventListener('ended', () => perekam.state === 'recording' && perekam.stop());

            this.sisa = DURASI_DETIK;
            this.keadaan = 'merekam';
            perekam.start(1000);

            this.pewaktu = setInterval(() => {
                this.sisa = Math.max(0, Math.ceil((selesaiPada - Date.now()) / 1000));

                if (this.sisa === 0 && perekam.state === 'recording') {
                    perekam.stop();
                }
            }, 200);
        },

        simpan(berkas, detik) {
            if (this.tautan) {
                URL.revokeObjectURL(this.tautan);
            }

            this.tautan = URL.createObjectURL(berkas);
            this.namaBerkas = `pratinjau-layar-${stempelWita()}.mp4`;
            this.ukuran = ukuranBerkas(berkas.size);
            this.keadaan = 'siap';
            this.pesan = detik < DURASI_DETIK
                ? `Perekaman berhenti lebih awal: ${detik} detik terekam. Video sudah diunduh.`
                : `Video ${DURASI_DETIK} detik sudah diunduh (${this.ukuran}).`;

            this.$nextTick(() => this.$refs.unduh.click());
        },

        batal(pesan) {
            this.hentikanAliran();
            this.keadaan = 'siap';
            this.pesan = pesan;
        },

        hentikanAliran() {
            this.aliran?.getTracks().forEach((jalur) => jalur.stop());
            this.aliran = null;
            document.documentElement.style.overflow = '';
        },
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('rekamPratinjau', rekamPratinjau);
});
