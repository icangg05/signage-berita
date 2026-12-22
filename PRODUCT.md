# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack

Laravel 13 (PHP 8.5.12) dengan SQLite, berjalan lewat Docker Compose. Layar signage: Blade + Alpine.js + Tailwind CSS v4, data diambil lewat `fetch()` ke endpoint JSON (tanpa session, supaya halaman bisa menyala berhari-hari). Panel admin: Livewire 4. Pilihan ini permintaan pengguna (Laravel, Tailwind, Alpine/Livewire, Exo 2, Docker Compose).

## Users

**Penonton utama: Kepala Dinas Kominfo Kota Kendari, tamu dinas dari daerah lain, dan pejabat yang duduk di meja rapat Command Center**, menghadap layar tengah dari jarak sekitar 3,5 sampai 5 meter. Mereka tidak menyentuh atau mengendalikan layar; mereka membaca sekilas di sela rapat atau kunjungan. Tamu yang berdiri di belakang ruangan membaca dari sekitar 7 meter.

**Operator: staf Diskominfo yang menjaga Command Center.** Mereka mengatur layar dari panel admin (jumlah berita, durasi, susunan panel, menyembunyikan berita tertentu) dan sesekali memakai keyboard PC layar.

## Product Purpose

Layar tengah video wall Command Center menampilkan berita resmi Kota Kendari secara otomatis: berita terbaru beserta isi lengkapnya, bergantian tanpa disentuh. Permintaan langsung Kepala Dinas Kominfo. Berhasil bila:

1. Layar selalu menampilkan berita terbaru tanpa ada yang perlu me-reload atau mengurusnya setiap hari.
2. Judul dan isi berita terbaca dari kursi rapat.
3. Layar tidak pernah menampilkan galat, halaman kosong, atau dialog peramban di depan tamu, termasuk saat internet kantor putus.

## Positioning

Satu-satunya tampilan berita Pemkot yang dirancang untuk video wall Command Center Kota Kendari: membaca langsung dari portal berita resmi kota (berita.kendarikota.go.id), menyalin gambarnya ke server lokal, dan menyusun teks mengikuti garis panel wall yang sebenarnya.

## Operating Context

- **Layar**: video wall tengah Command Center, diperkirakan dari foto ±4,9 × 2,1 m, susunan 4 × 3 panel LCD 55" berbingkai (bezel), rasio sekitar 64:27. Perkiraan, belum diukur di lokasi; susunan panel bisa diubah di admin. Dinding samping kiri dan kanan menampilkan CCTV kota.
- **Peramban**: Chrome mode kiosk di PC yang tersambung ke controller video wall; output yang disarankan 3840 × 1620 atau 2560 × 1080.
- **Bahasa dan waktu**: Bahasa Indonesia, jam WITA (Asia/Makassar).
- **Sumber data**: REST API WordPress `berita.kendarikota.go.id/wp-json/wp/v2/posts`. Cloudflare memblokir IP datacenter, jadi ada alamat cadangan (relay SPPD) yang bisa diisi di admin.
- **Bentuk konten**: sampul berita adalah poster jadi 4:5 dengan judul, logo Pemkot, tanggal, dan akun media sosial tercetak di gambar. Isi berita ±300 sampai 450 kata dalam paragraf, dengan 3 sampai 8 foto dokumentasi lanskap 3:2.

## Capabilities and Constraints

- Tiap berita: fase **sampul** (poster, ±8 detik) lalu fase **baca** (foto dokumentasi bergantian, judul, isi berita). Keputusan pengguna.
- Isi berita **bergulir dari atas ke bawah**, lama gulirnya mengikuti kecepatan membaca cepat (bawaan 250 kata/menit) dan panjang berita. Revisi pengguna, menggantikan tampilan per halaman.
- Jam di pita kepala menampilkan detik dengan animasi pergantian angka. Revisi pengguna.
- Kursor mouse tampil saat dipakai dan hilang sendiri setelah beberapa detik diam. Revisi pengguna.
- Bawaan **10 berita** diputar; semua pengaturan lewat **panel admin**, bukan `.env`. Keputusan pengguna.
- Sinkron berkala dari API (bawaan tiap 15 menit, diatur di admin); layar mengambil perubahan tanpa reload.
- Tidak ada interaksi sentuh. Keyboard operator: → berikut, ← sebelumnya, spasi jeda, G garis kalibrasi.
- Teks tidak boleh terpotong garis bezel antarpanel.

## Brand Commitments

- Identitas Pemerintah Kota Kendari dan Dinas Komunikasi dan Informatika Kota Kendari: Lambang Kota Kendari (salinan di `public/image/`).
- Huruf **Exo 2**, sama dengan portal kendarikota.go.id dan berita.kendarikota.go.id (permintaan pengguna).
- Keluarga visual situs Pemkot (kdi-kendarikota, kdi-beritakota): navy kota sebagai bidang besar, biru aksi, kuning ticker.

## Evidence on Hand

- Berita, poster sampul, dan foto dokumentasi asli dari API berita.kendarikota.go.id (ditarik saat sinkron).
- Foto ruang Command Center dari pengguna (dipakai untuk memperkirakan ukuran wall).
- Referensi kiosk sebelumnya: `../slides-berita` (Next.js, potret).
- Tidak ada kutipan, statistik, atau klaim tambahan; jangan mengarang.

## Product Principles

1. Terbaca dari kursi rapat lebih penting daripada memuat banyak hal sekaligus.
2. Layar tidak boleh terlihat rusak: data terakhir yang baik selalu lebih baik daripada layar kosong atau pesan galat.
3. Berita resmi Pemkot tampil apa adanya: judul, isi, dan foto dari sumbernya, tanpa ringkasan atau tafsir.
4. Operator mengatur dari admin; layar tidak perlu disentuh.

## Accessibility & Inclusion

Jarak baca 3,5 sampai 7 meter: ukuran huruf isi sekitar 3,3% tinggi layar, kontras tinggi, isi bergulir pelan dan rata dengan jeda diam di awal dan akhir, gerakan transisi tenang. Dengan `prefers-reduced-motion`, isi melompat per layar dan jam berganti dengan pudar tanpa perpindahan.
