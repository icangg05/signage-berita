---
name: Berita Kota Kendari · Layar Command Center
description: Berita resmi Pemkot Kendari dibaca di video wall seperti koran yang dicetak di atas kisi panel.
colors:
  dasar-malam: "#0b1c2f"
  navy-kota: "#173454"
  navy-tekan: "#10263f"
  biru-aksi: "#1a5590"
  biru-langit: "oklch(0.8 0.085 251)"
  kuning-sorot: "#ffd447"
  tinta-terang: "oklch(0.965 0.008 250)"
  tinta-isi: "oklch(0.93 0.014 250)"
  kertas-krem: "#f5f1e8"
  krem-tua: "#e9e2d3"
  garis-krem: "#d9d0bf"
  tinta-gelap: "#16212e"
  tinta-redup: "#586373"
  hijau-berhasil: "#1d6b45"
  merah-gagal: "#a4261d"
typography:
  judul-sampul:
    fontFamily: "Exo 2, ui-sans-serif, system-ui, sans-serif"
    fontSize: "calc(100vh / 24 * 1.62)"
    fontWeight: 750
    lineHeight: "calc(100vh / 24 * 2)"
    letterSpacing: "-0.012em"
  judul-baca:
    fontFamily: "Exo 2, ui-sans-serif, system-ui, sans-serif"
    fontSize: "calc(100vh / 24 * 1.16)"
    fontWeight: 750
    lineHeight: "calc(100vh / 24 * 1.45)"
    letterSpacing: "-0.012em"
  dek:
    fontFamily: "Exo 2, ui-sans-serif, system-ui, sans-serif"
    fontSize: "calc(100vh / 24 * 0.82)"
    fontWeight: 450
    lineHeight: "calc(100vh / 24 * 1.25)"
  isi:
    fontFamily: "Exo 2, ui-sans-serif, system-ui, sans-serif"
    fontSize: "calc(100vh / 24 * 0.8)"
    fontWeight: 450
    lineHeight: "calc(100vh / 24 * 4 / 3)"
  meta:
    fontFamily: "Exo 2, ui-sans-serif, system-ui, sans-serif"
    fontSize: "calc(100vh / 24 * 0.42)"
    fontWeight: 600
  jam:
    fontFamily: "Exo 2, ui-sans-serif, system-ui, sans-serif"
    fontSize: "calc(100vh / 24 * 0.6)"
    fontWeight: 700
    fontFeature: "tnum"
rounded:
  sudut: "3px"
spacing:
  baris: "calc(100vh / (8 * panel_baris))"
  tepi: "calc(baris * 0.9)"
  panel-baris: "calc(baris * 8)"
components:
  pita-kepala:
    backgroundColor: "{colors.navy-kota}"
    textColor: "{colors.tinta-terang}"
    height: "{spacing.baris}"
  pita-kaki:
    backgroundColor: "{colors.navy-kota}"
    textColor: "{colors.tinta-terang}"
    height: "{spacing.baris}"
  lencana-baru:
    backgroundColor: "{colors.kuning-sorot}"
    textColor: "{colors.navy-tekan}"
    rounded: "{rounded.sudut}"
  tombol-admin:
    backgroundColor: "{colors.biru-aksi}"
    textColor: "#ffffff"
    rounded: "{rounded.sudut}"
    padding: "8px 16px"
  tombol-admin-hover:
    backgroundColor: "{colors.navy-kota}"
  tombol-admin-kedua:
    backgroundColor: "#ffffff"
    textColor: "{colors.navy-kota}"
    rounded: "{rounded.sudut}"
    padding: "8px 16px"
  isian-admin:
    backgroundColor: "#ffffff"
    textColor: "{colors.tinta-gelap}"
    rounded: "{rounded.sudut}"
    padding: "8px 12px"
---

# Design System: Berita Kota Kendari · Layar Command Center

## Overview

**Creative North Star: "Koran Kota di Atas Kisi Panel"**

Video wall Command Center dibaca seperti halaman koran kota yang dicetak tepat di atas kisi panelnya sendiri. Satu baris teks adalah satuan ukur semua hal: satu panel setinggi delapan baris, sehingga garis bezel jatuh di sela baris judul dan dek. Isi berita bergulir pelan dari atas ke bawah dengan laju membaca cepat, seperti gulungan naskah yang dibaca bersama. Yang tampil adalah berita resmi apa adanya, yaitu poster, judul, isi, dan foto dokumentasi dari portal berita, disusun dengan disiplin cetak, bukan dengan efek layar.

Sistem ini sengaja menolak bawaan kategori signage: slideshow foto penuh dengan kartu kaca melayang, teks berjalan mendatar (marquee/ticker), dan angka besar penghias. Ruangan terang dan dinding samping penuh CCTV, jadi dasarnya navy dalam yang menyamarkan bezel dan beda kecerahan antarpanel. Kuning hanya dipakai sebagai sinyal.

Panel admin memakai keluarga yang sama dalam bentuk kertas: kertas krem, kartu putih, pita navy di atas, dan biru aksi untuk tindakan.

**Key Characteristics:**
- Satu satuan ukur (`--L`, tinggi satu baris) menurunkan semua ukuran huruf, jarak, dan pita.
- Dua fase per berita: sampul (poster + judul besar), lalu baca (foto dokumentasi + isi yang bergulir pelan).
- Navy untuk bidang, kuning untuk sinyal, Exo 2 untuk semua huruf.
- Gerak hanya untuk membaca dan waktu: isi bergulir rata sesuai kecepatan baca, jam berdetik tiap detik, selebihnya diam.

## Colors

Keluarga warna situs Pemkot Kendari: navy untuk bidang, biru langit untuk keterangan, kuning untuk sinyal.

### Primary
- **Navy Kota** (#173454): hanya untuk pita kepala dan pita kaki layar, serta pita atas panel admin.
- **Biru Aksi** (#1a5590): tombol utama dan tautan di admin.

### Secondary
- **Kuning Sorot** (#ffd447): sinyal saja, yaitu lencana BARU, segmen kemajuan yang sedang berjalan, garis kalibrasi, dan tautan "Buka layar" di pita admin.

### Neutral
- **Dasar Malam** (#0b1c2f): seluruh permukaan layar di luar pita; turunan Navy Tekan yang lebih dalam.
- **Navy Tekan** (#10263f): latar area media sebelum gambar dimuat; teks di atas kuning.
- **Biru Langit** (oklch(0.8 0.085 251)): meta (tanggal, jam), dek, nama instansi, dan label di pita.
- **Tinta Terang** (oklch(0.965 0.008 250)): judul dan teks penting di layar.
- **Tinta Isi** (oklch(0.93 0.014 250)): isi berita, sedikit lebih redup dari judul.
- **Kertas Krem** (#f5f1e8), **Krem Tua** (#e9e2d3), **Garis Krem** (#d9d0bf): latar, pemisah, dan garis tepi di admin.
- **Tinta Gelap** (#16212e) dan **Tinta Redup** (#586373): teks dan bantuan di admin.
- **Hijau Berhasil** (#1d6b45) dan **Merah Gagal** (#a4261d): status penarikan dan pesan validasi di admin, masing-masing dengan latar pucatnya (#e3f1e8, #fbe7e4).

### Named Rules
**The Pita Navy Rule.** Navy Kota hanya untuk pita. Bidang besar layar memakai Dasar Malam, bukan Navy Kota.

**The Kuning Sinyal Rule.** Kuning hanya muncul bila ada yang perlu diperhatikan: berita baru, langkah yang sedang berjalan, atau mode kalibrasi. Bila kuning dipakai untuk hiasan, sinyalnya hilang.

## Typography

**Satu keluarga huruf: Exo 2** (font variabel 100–900, di-host sendiri di `public/fonts/exo-2/`), sama dengan kendarikota.go.id dan berita.kendarikota.go.id. Penekanan dibuat lewat bobot dan ukuran, tidak pernah lewat keluarga huruf kedua.

### Hierarchy
Semua ukuran layar dinyatakan dalam `L` = tinggi layar ÷ (8 × jumlah baris panel); pada wall 4 × 3 berarti 1/24 tinggi layar (45 px pada 2560 × 1080).
- **Judul sampul** (750, 1,62L, baris 2L, tracking −0,012em, text-wrap balance): empat baris mengisi tepat satu baris panel. Bila tidak muat, turun ke 1,3L/1,6L, lalu ke 1,08L/1,33L. Bila masih tidak muat, dipotong di baris utuh dengan elipsis.
- **Judul baca** (750, 1,16L, baris 1,45L): judul di baris panel pertama selama fase baca, dengan cadangan 0,98L/1,2L dan 0,84L/1,05L.
- **Dek** (450, 0,82L, baris 1,25L, Biru Langit): kalimat pembuka di baris panel ketiga saat sampul, paling banyak 4 baris.
- **Isi** (450, 0,8L, baris 4/3L, satu kolom sekitar 65 karakter): paragraf diberi indent 1,6em tanpa jarak antarparagraf. Enam baris isi tepat mengisi satu baris panel.
- **Subjudul isi** (700, 0,88L, baris 4/3L, didahului satu baris kosong).
- **Meta** (600, 0,42L, Biru Langit) dan **jam** (700, 0,6L, angka tabular, HH.MM.SS; detik berwarna Biru Langit).
- **Admin**: Exo 2 pada ukuran biasa: judul halaman 1,5rem tebal, label 1rem semi-tebal, bantuan 0,875rem Tinta Redup.

**The Satu Huruf Rule.** Exo 2 dipakai di semua tempat: layar, admin, angka, dan jam.

## Layout

- **Kisi panel**: `--kolom` × `--baris` dari pengaturan admin. Separuh kiri (⌊kolom/2⌋ panel) adalah media yang menempel ke tepi wall; sisanya area teks. Wall LED tanpa bezel atau wall yang kurang dari 2 kolom memakai kisi maya 4 × 3.
- **Baris panel 1**: pita kepala (1L), lalu meta dan judul (fase baca, rata bawah setengah baris di atas bezel). **Baris panel 2–3**: jendela gulir isi, satu kolom selebar area teks, dari 0,3L di atas bezel baris panel 2 sampai pita kaki.
- **Fase sampul**: meta di dasar baris panel 1, judul mulai tepat di baris panel 2 (8L), dek di baris panel 3.
- **Tepi** 0,9L di kiri-kanan teks.
- **Layar tegak** (rasio < 1,2, misalnya ponsel): foto 34vh di atas, lalu meta, judul, dan isi satu kolom; L = min(tinggi/24, lebar/13).
- **Admin**: lebar maksimal 72rem, padding 1,5rem, jarak antarbagian 2rem; formulir dua kolom mulai 40rem.

**The Bezel Rule.** Teks yang diam (meta, judul, dek) memakai tinggi baris yang membagi 8L, sehingga bezel jatuh di sela baris. Isi yang bergulir pasti melintasi bezel, jadi gerakannya pelan dan rata agar baris yang melintas tetap terbaca. Aktifkan "Garis kalibrasi"; tidak boleh ada huruf judul yang tertimpa garis kuning.

## Elevation & Depth

Datar dengan pelapisan tonal. Kedalaman datang dari beda nilai navy (Dasar Malam di bawah, Navy Kota di pita) dan dari foto.

**Shadow Vocabulary**
- **Bayang pita** (`0 0.08L 0.5L rgb(0 0 0 / 0.35)`): di bawah pita kepala layar, memisahkannya dari foto yang menempel. Pita kepala punya `view-transition-name` sendiri sehingga bayangnya tetap di atas foto selama View Transition; tanpa itu foto menutupi bayangan lalu bayangan muncul mendadak di akhir transisi.
- **Bayang poster** (`0 0.35L 1.4L -0.15L rgb(0 0 0 / 0.6)`): poster sampul di atas latar duotone.

Admin tidak memakai bayangan; kartu dibatasi garis Garis Krem.

## Shapes

Sudut 3px di semua tempat (lencana, poster, kartu, tombol, isian). Satu-satunya bentuk bulat adalah sakelar "Tampil di layar" di admin. Foto dokumentasi tidak pernah dipotong menjadi bentuk lain: selalu persegi panjang, `cover`, dan menempel ke tepi wall. Poster selalu utuh (`contain`).

## Components

### Pita kepala
Tenang dan resmi: berisi lambang Kota Kendari, BERITA KOTA KENDARI (800, huruf besar), garis tipis, Dinas Komunikasi dan Informatika (Biru Langit), lalu di kanan tanggal, jam berdetik, dan WITA. Tingginya tepat 1L, berlatar Navy Kota.

### Jam berdetik
HH.MM.SS WITA, dengan setiap angka di slotnya sendiri seperti penghitung mekanis. Saat angka berganti, angka lama dan angka baru naik bersama sejauh 1,3em (480ms, `cubic-bezier(0.65, 0, 0.25, 1)`, kabur gerak 0,06em), terpotong masker pudar di tepi slot. Angka yang berganti bersamaan (09.59.59 ke 10.00.00) bergulir berurutan dari kanan dengan jeda 70ms. Dengan gerak dikurangi, angka lama pudar dulu (120ms), baru angka baru muncul (180ms), tanpa perpindahan.

### Jendela gulir isi
Saat berpindah dari sampul, judul naik ke posisi baca (View Transition 1000ms) sementara dek memudar dalam 300ms. Begitu judul mulai naik, isi muncul baris demi baris dari atas: baris pertama mulai 200ms, baris berikutnya menyusul tiap 110ms, dan tiap baris pudar sambil naik 0,45 tinggi baris selama 700ms (`cubic-bezier(0.16, 1, 0.3, 1)`). Hanya baris yang terlihat di jendela yang dianimasikan, jadi seluruh jendela terisi dalam sekitar 2 detik. Isi lalu diam sampai 4,5 detik sejak fase baca dimulai, bergulir dari atas ke bawah, lalu diam 4 detik di baris terakhir. Lama gulir = jumlah kata ÷ kecepatan baca (bawaan 250 kata/menit, laju membaca cepat), dibatasi "Lama baca paling singkat" dan "paling lama" di admin. Gerakannya rata dengan percepatan kuadrat 1,5 detik di awal dan akhir. Tepi atas memudar sepanjang 0,9L dan tepi bawah 1,6L, jadi baris yang naik larut sebelum sampai ke judul dan baris berikutnya muncul pelan dari atas pita kaki. Dengan gerak dikurangi, isi melompat per sekitar tiga perempat jendela, menyisakan dua baris lama, dan setiap layar tampil sama lama; isi tidak dipecah per baris, cukup memudar 600ms tanpa gerak naik.

### Media dan duotone
Di fase sampul, poster ditampilkan utuh di atas foto dokumentasi pertama yang diberi duotone navy: grayscale, kecerahan 0,5, blend `color` Navy Kota, dan vinyet. Di fase baca, foto dokumentasi berwarna penuh berganti setiap "Ganti foto" dengan crossfade menutup 1,1 detik (`cubic-bezier(0.45, 0, 0.55, 1)`): foto baru memudar masuk di atas foto lama, dan foto lama baru disembunyikan setelah tertutup penuh, sehingga gambar tidak meredup di tengah transisi. Vinyet (tepi gelap) selalu berada di atas semua gambar, baik latar, foto, maupun poster, dan tidak ikut berganti, jadi tepi gelap tidak pernah muncul tiba-tiba saat gambar berganti. Poster dan latar duotone memudar 0,9 detik dengan kurva yang sama saat sampul berganti ke baca. Selalu satu jenis transisi (pudar), tidak pernah acak atau bergeser: gerak yang berubah-ubah menarik mata dari isi berita. Bila berita tidak punya foto, poster tetap tampil.

### Meta berita
Satu baris setinggi 1L: "Berita n dari N" (Tinta Terang), tanggal, titik, jam WITA (Biru Langit), dan lencana BARU (Kuning Sorot, teks Navy Tekan, 800, tracking 0,08em) untuk berita yang terbit kurang dari 24 jam lalu.

### Pita kaki
Di bawah media: label BERIKUTNYA dan judul berita berikutnya (satu baris, dengan elipsis). Di bawah teks: segmen kemajuan (sampul setengah lebar, lalu satu segmen untuk seluruh lama baca). Segmen yang berjalan terisi kuning, segmen yang selesai putih 55%. Di sampingnya "Diperbarui HH.MM WITA" dan sumber berita.

### Lapisan kalibrasi
Garis kuning 2px di setiap bezel, label "Panel b.k", lingkaran dan bujur sangkar uji, serta satu petunjuk. Dinyalakan dari admin atau dengan tombol G di PC wall.

### Tombol admin
Tombol utama Biru Aksi dengan teks putih semi-tebal, padding 8 × 16px; saat hover menjadi Navy Kota. Fokus ditandai outline 2px Biru Aksi dengan offset 2px; saat disabled opasitas 60% dan kursor wait. Tombol kedua putih dengan garis Garis Krem dan teks Navy Kota; garis menjadi Navy Kota saat hover.

### Isian admin
Putih, garis Garis Krem, padding 8 × 12px, angka tabular. Saat fokus garis menjadi Biru Aksi dengan outline Biru Aksi 25%. Saat galat garis menjadi Merah Gagal, diikuti pesan merah semi-tebal di bawahnya. Teks bantuan Tinta Redup 0,875rem.

### Lencana status
"Berhasil" (hijau di latar hijau pucat), "Gagal" (merah di latar merah pucat), "Berjalan" (Navy di Krem Tua); huruf besar 0,75rem tebal.

## Do's and Don'ts

### Do:
- **Do** turunkan setiap ukuran layar dari L (`calc(var(--L) * n)`), dan pastikan tinggi baris teks adalah 1L atau kelipatan yang membagi 8L.
- **Do** tampilkan poster utuh (`object-fit: contain`) dan foto dokumentasi menempel ke tepi wall.
- **Do** ganti berita dengan crossfade (500–900ms, `cubic-bezier(0.16, 1, 0.3, 1)`); judul berpindah dari sampul ke baca dengan View Transition, dan isi muncul baris demi baris begitu judul mulai naik.
- **Do** samakan laju gulir isi dengan kecepatan baca dari admin, dan beri jeda diam di awal dan akhir gulir.
- **Do** sembunyikan kursor 3 detik setelah mouse diam; kursor muncul lagi begitu mouse digerakkan.
- **Do** pakai Kuning Sorot hanya untuk BARU, kemajuan yang berjalan, dan kalibrasi.
- **Do** tampilkan data terakhir yang baik ketika server atau internet putus; layar tidak pernah menampilkan galat.

### Don't:
- **Don't** pakai teks berjalan mendatar (marquee/ticker), kartu kaca, atau blur dekoratif. Kabur gerak hanya boleh di angka jam yang sedang bergulir.
- **Don't** pasang label kategori atau eyebrow di atas judul.
- **Don't** pakai Navy Kota sebagai bidang besar; bidang besar adalah Dasar Malam.
- **Don't** pakai glyph Unicode atau emoji sebagai ikon; pakai SVG garis 2px.
- **Don't** pakai keluarga huruf kedua, termasuk monospace untuk angka; pakai angka tabular Exo 2.
- **Don't** biarkan bezel memotong baris judul atau dek; periksa dengan Garis kalibrasi setiap kali susunan panel berubah.
- **Don't** gulir isi lebih cepat dari yang bisa dibaca; naikkan "Lama baca paling lama" bila berita panjang terasa terburu-buru.
