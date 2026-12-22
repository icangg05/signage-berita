# Layar Berita Kota Kendari

Halaman untuk video wall di tengah ruang Command Center. Isinya berita terbaru Kota Kendari dari
[berita.kendarikota.go.id](https://berita.kendarikota.go.id). Setiap berita dibuka dengan poster dan judul besar, lalu
isinya bergulir pelan dari atas ke bawah di samping foto dokumentasi. Lama gulir mengikuti panjang berita dan kecepatan
membaca cepat (bawaan 250 kata per menit). Berita ditarik otomatis dari API dan layar memperbarui dirinya sendiri
tanpa dimuat ulang. Semua pengaturan dilakukan lewat panel admin.

- Layar: `http://<server>:8010/`
- Admin: `http://<server>:8010/admin`

Stack: Laravel 13 di PHP 8.5.12, SQLite, Tailwind CSS 4, Alpine.js (layar), Livewire 4 (admin), font Exo 2.
Semuanya berjalan lewat Docker Compose, jadi PHP dan Node tidak perlu dipasang di mesin.

## Menjalankan (produksi)

```bash
cp .env.example .env
#   APP_ENV=production, APP_DEBUG=false, APP_URL=http://<alamat-server>:8010, LOG_STACK=daily, LOG_LEVEL=warning

docker compose build
docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show
#   salin hasilnya ke APP_KEY= di .env

docker compose up -d
docker compose exec -u www-data app php artisan admin:buat
```

`admin:buat` tanpa argumen membuat akun dengan nama pengguna `admin` dan kata sandi acak 16 karakter (huruf kapital,
huruf kecil, angka, dan simbol). Kata sandi itu hanya ditampilkan sekali di terminal, jadi catat saat itu juga. Masuk
ke panel admin cukup dengan nama pengguna dan kata sandi. Setelah 3 kali salah, formulir masuk dikunci 60 detik.

Kata sandi, baik dari `--sandi` maupun dari halaman **Kata sandi** di admin, paling sedikit 8 karakter dan memuat
huruf kapital, huruf kecil, serta simbol. Setelah kata sandi diganti, sesi di perangkat lain (termasuk "ingat saya")
otomatis keluar.

Saat pertama kali menyala, kontainer `app` langsung menarik berita di latar belakang. Selama menunggu, layar
menampilkan "Menyiapkan berita…" lalu mulai sendiri begitu data masuk. Kontainer `scheduler` menjalankan
`berita:sinkron` setiap menit; perintah itu sendiri yang memutuskan kapan menarik berita, mengikuti "Jarak penarikan"
di admin. Pilihannya 5 menit, 15 menit, 30 menit, atau 1 jam, dan penarikan selalu jatuh tepat di jam dinding WITA:
5 menit pada xx.00, xx.05, xx.10, dan seterusnya; 15 menit pada xx.00, xx.15, xx.30, xx.45; 30 menit pada xx.00 dan
xx.30; 1 jam setiap pergantian jam.

Database, gambar yang sudah disalin, dan log tersimpan di `storage/` proyek, sehingga tetap ada walaupun image dibangun
ulang. Setiap kali kode berubah, jalankan `docker compose up -d --build`.

Perintah artisan di kontainer selalu dijalankan sebagai `www-data` supaya berkas di `storage/` tidak menjadi milik root:

```bash
docker compose exec -u www-data app php artisan berita:sinkron --paksa   # tarik sekarang
docker compose exec -u www-data app php artisan admin:buat               # buat akun admin / buat sandi acak baru
docker compose exec -u www-data app php artisan admin:buat nama --sandi='…'  # akun lain, atau sandi pilihan sendiri
```

Tulis `--sandi` dalam kutip tunggal, karena simbol seperti `$` dan `!` diartikan lain oleh shell.

## Pengembangan

Kode dari host di-bind mount ke kontainer, jadi perubahan PHP dan Blade langsung terlihat.

```bash
C="docker compose -f compose.yml -f compose.dev.yml"
$C up -d app scheduler                  # http://localhost:8010
$C --profile vite up -d vite            # Vite HMR di port 5175 (atau: $C run --rm npm run build)
$C run --rm php artisan test --compact  # tes
$C run --rm --entrypoint vendor/bin/pint php     # rapikan kode PHP
```

## Memasang di PC video wall

1. Atur output grafis PC ke resolusi yang sebanding dengan wall: **3840 × 1620** atau **2560 × 1080** untuk wall
   4 × 3 panel 55" (rasio 64:27). Resolusi 16:9 akan diregangkan controller, dan hasilnya terlihat pada lingkaran
   kalibrasi.
2. Matikan sleep, screensaver, dan pembaruan otomatis yang bisa memunculkan dialog.
3. Jalankan Chrome dalam mode kiosk saat login, misalnya lewat shortcut di folder Startup:

   ```
   chrome --kiosk --noerrdialogs --disable-session-crashed-bubble --disable-infobars http://<server>:8010/
   ```

Layar memuat ulang dirinya sendiri setiap hari pukul 06.00 dan 18.00 WITA. Setelah aset diperbarui atau ada galat
JavaScript, layar juga memuat ulang begitu berita yang sedang tayang selesai. Pemuatan ulang hanya terjadi bila server
bisa dihubungi, sehingga wall tidak pernah berakhir di halaman galat peramban; bila server sedang tak terjangkau pada
pukul 06.00 atau 18.00, layar memuat ulang paling lambat 5 detik setelah server kembali menjawab.

Bila layar perlu disegarkan tanpa ke PC wall, tekan **Muat ulang layar** di Beranda admin. Semua layar yang terbuka,
termasuk pratinjau di admin, memuat ulang halaman dalam 5 detik tanpa menunggu berita yang sedang tayang selesai.
Antarperintah ada jeda 10 detik, berlaku untuk semua admin, supaya wall tidak dimuat ulang beruntun.
Tombol **Tarik berita sekarang** berjeda 1 menit, juga untuk semua admin dan tetap terkunci walau halaman dibuka ulang.

### Rekam video pratinjau

Tombol **Rekam video** di kartu pratinjau Beranda admin merekam kotak pratinjau menjadi MP4 30 fps lalu langsung
mengunduhnya, untuk dikirim lewat WhatsApp atau surel. Durasinya dipilih di sebelah tombol, 20 sampai 60 detik
(±4 MB per 20 detik), dan diingat oleh peramban. Saat dialog berbagi muncul, pilih **Tab ini**, lalu biarkan tab tetap
terbuka di depan sampai perekaman selesai. Selama merekam, kursor disembunyikan di halaman admin supaya tidak ikut
terekam, dan muncul lagi setelah selesai. Video selalu dibuka dari awal berita pertama: begitu tab dipilih, pratinjau
kembali ke sampul berita 1 dan perekaman dimulai dari situ.

Perekaman berjalan di peramban, jadi ada syaratnya: Chrome atau Edge versi desktop, dan admin dibuka lewat **HTTPS**
(atau `http://localhost`). Lewat alamat `http://<server>:8010` biasa, peramban memblokir perekaman layar dan tombolnya
nonaktif dengan penjelasan. Bila HTTPS belum tersedia, di komputer yang dipakai merekam buka
`chrome://flags/#unsafely-treat-insecure-origin-as-secure`, isi `http://<server>:8010`, pilih **Enabled**, lalu
mulai ulang Chrome.

Bila server sendiri menjawab dengan galat 500 atau 503 (misalnya saat `php artisan down`), halaman galat bertema
layar mencoba lagi otomatis setiap 30 detik, jadi wall kembali menayangkan berita tanpa disentuh begitu server pulih.
Galat 429 mencoba lagi setelah waktu tunggu yang diberikan server.
Halaman galat lain (404, 403, 419, dan seterusnya) ada di `resources/views/errors/` dan tidak memakai aset Vite.

Kursor mouse tersembunyi selama tayangan. Kursor muncul begitu mouse digerakkan, lalu hilang lagi setelah 3 detik diam.

### Tombol keyboard di PC wall

| Tombol | Fungsi |
| --- | --- |
| → | Langkah berikutnya (sampul → isi bergulir → berita berikut) |
| ← | Ulangi berita ini, atau berita sebelumnya bila sedang di sampul |
| Spasi | Jeda / lanjut (gulir isi ikut berhenti) |
| G | Garis kalibrasi nyala/mati (hanya di PC ini) |

## Kalibrasi panel

Ukuran wall dan susunan panelnya baru diperkirakan dari foto ruangan (±4,9 × 2,1 m, 4 × 3 panel). Setelah layar
terpasang:

1. Di **Admin → Pengaturan → Layar**, isi jumlah kolom dan baris panel yang sebenarnya, lalu nyalakan
   **Garis kalibrasi**. Dalam 30 detik, wall menampilkan garis kuning di setiap sambungan panel, label "Panel b.k",
   serta lingkaran dan bujur sangkar uji.
2. Garis kuning harus jatuh tepat di bezel. Bila meleset, periksa susunan panel dan pengaturan controller video wall.
3. Lingkaran harus bulat dan kotak harus persegi. Bila lonjong, berarti output PC diregangkan, jadi ganti resolusinya
   (lihat langkah 1 di atas).
4. Tunggu fase sampul dan pastikan tidak ada baris judul yang terpotong bezel. Judul dan dek diatur pada kisi delapan
   baris per panel. Isi berita bergulir, jadi wajar bila barisnya melintasi bezel.
5. Matikan lagi **Garis kalibrasi**.

Untuk layar LED tanpa sambungan antarpanel, nyalakan **Layar tanpa bezel**.

## Bila API berita diblokir (API cadangan)

`berita.kendarikota.go.id` berada di belakang Cloudflare, yang biasanya memblokir alamat IP pusat data. Jika server ini
di-hosting di pusat data dan penarikan selalu gagal dengan HTTP 403, isi **Alamat API cadangan** di admin dengan relay
yang bisa dihubungi server ini. Jawaban relay boleh berupa daftar berita WordPress apa adanya, atau objek yang menyimpan
daftar itu di `data` (misalnya `{"ok": true, "data": [...]}`). Alamat baru hanya bisa disimpan setelah tombol
**Cek koneksi** menunjukkan tersambung.

Bila API utama dan cadangan sama-sama gagal, layar tetap memutar berita terakhir beserta gambarnya, karena gambar semua
berita tersimpan, termasuk yang antre, sudah disalin ke `storage/app/public/berita/`. Admin mencatat penarikan itu sebagai gagal di Beranda.

## Admin

- **Beranda**: status penarikan terakhir dan berikutnya, status **Video wall** (terhubung atau tidak, dari panggilan
  layar ke server tiap 5 detik, dianggap terputus setelah 15 detik tanpa kabar; pratinjau admin tidak dihitung;
  kartunya memperbarui diri tanpa muat ulang), tombol **Tarik berita sekarang**, pratinjau layar,
  dan riwayat penarikan.
- **Berita**: semua berita hasil penarikan, masing-masing dengan sakelar **Tampil di layar**. Berita yang
  disembunyikan tetap tersembunyi walaupun ditarik ulang.
- **Pengaturan**: tiga menu. **Pemutaran**: jumlah berita (bawaan 10), lama sampul, kecepatan baca (bawaan
  250 kata/menit), lama baca paling singkat dan paling lama (bawaan 20 dan 240 detik), dan jarak ganti foto. Lama gulir
  isi = jumlah kata ÷ kecepatan baca, dibatasi kedua batas itu. **Penarikan berita**: jarak penarikan (bawaan 15 menit)
  dan alamat API. **Layar**: susunan panel dan garis kalibrasi. Tiap menu punya tombol **Reset ke bawaan** yang mengisi
  ulang isian menu itu; perubahan baru berlaku setelah **Simpan pengaturan**, yang menyimpan semua menu sekaligus.
- **Kata sandi**: mengganti kata sandi akun yang sedang masuk.

Semua perubahan sampai ke layar paling lambat 30 detik kemudian, tanpa memuat ulang halaman layar.
