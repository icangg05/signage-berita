---
version: 1
slug: "resources-views-layar-blade-php"
primary_target: "resources/views/layar.blade.php"
related_targets: ["resources/js/layar.js","resources/css/layar.css"]
---

# Layar video wall: Berita Kota Kendari

- **Scope:** `resources/views/layar.blade.php`, `resources/js/layar.js`, `resources/css/layar.css` (halaman `/`).
- **Mode:** Read (penonton datang untuk memahami berita), tanpa interaksi sentuh.
- **Audience:** Kadis, tamu dinas, pejabat di meja rapat Command Center, 3,5 sampai 5 m dari wall; tamu berdiri sampai 7 m.
- **Job:** sekilas tahu berita apa (sampul + judul), lalu bisa membaca isinya yang bergulir pelan tanpa menyentuh apa pun.
- **Proof:** berita, poster, dan foto dokumentasi asli dari berita.kendarikota.go.id.
- **Constraints:** video wall 4 × 3 panel LCD 55" berbezel (perkiraan, diatur di admin), rasio sekitar 64:27, baris judul tidak boleh terpotong bezel; isi bergulir rata dengan laju membaca cepat; kursor hanya tampil saat mouse dipakai; tidak pernah menampilkan galat atau layar kosong.
- **Open decisions:** ukuran wall dan susunan panel sebenarnya belum diukur di lokasi (kalibrasi lewat admin).

## Direction contract

**THESIS:** Wall ini dibaca seperti halaman koran kota yang dicetak di atas kisi panel wall itu sendiri: judul dan dek duduk di grid 8 baris per panel sehingga bezel jatuh di sela baris, dan isi berita bergulir pelan seperti gulungan naskah yang dibaca bersama. Menolak bawaan kategori signage: slideshow foto penuh dengan kartu kaca melayang dan ticker berjalan mendatar.

**OWN-WORLD:** Dasar navy dalam (turunan `kota-tekan` #10263f) di seluruh permukaan; pita navy `kota` #173454 hanya untuk kepala dan kaki. Teks putih bertint navy, meta biru `aksi-terang`, kuning `sorot` #ffd447 hanya untuk sinyal: lencana BARU, segmen kemajuan yang sedang berjalan. Exo 2 saja, penekanan lewat bobot dan ukuran. Sudut 3px. Foto menempel ke tepi wall; poster selalu utuh, di atas duotone navy dari foto dokumentasi.

**STORY:** Pejabat menoleh ke wall: melihat poster resmi dan judul besar, langsung tahu beritanya. Menoleh lagi: judul sudah naik ke kepala kolom, isi berita bergulir pelan dari atas ke bawah di samping foto dokumentasi yang berganti, cukup pelan untuk diikuti dari kursi. Kaki wall memberi tahu berita berikutnya dan bahwa data masih segar (jam WITA yang berdetik, "Diperbarui").

**FIRST VIEWPORT:** Pita kepala selebar wall setinggi 1 baris grid (lambang, BERITA KOTA KENDARI, Dinas Kominfo; kanan: tanggal dan jam WITA HH.MM.SS yang angkanya bergulir seperti penghitung mekanis). Separuh kiri (kolom panel 1 sampai 2) poster utuh di tengah duotone. Separuh kanan: baris panel 1 berisi meta (Berita 3 dari 10, tanggal, jam, lencana BARU; tanpa label kategori, karena label di atas judul dilarang craft floor); baris panel 2 judul ukuran sampul; baris panel 3 kalimat pembuka sebagai dek. Pita kaki 1 baris grid: segmen kemajuan, "Berikutnya: judul", "Diperbarui 10.35 WITA". Tanpa tombol. Gerak khas: saat sampul berganti ke mode baca, judul turun ukuran dan naik ke baris panel 1 (FLIP), poster memberi jalan ke foto, isi berita muncul di baris 2 sampai 3 lalu mulai bergulir.

**FORM:** seed: none (pinned) dunia dipin oleh permintaan: "font memakai exo2 (agar sama dengan tema kdi-kendarikota)"; pengalaman dipin oleh jawaban pengguna: "Sampul lalu artikel (Recommended): Tiap berita dibuka dengan poster sampul ±8 detik, lalu pindah ke mode baca: foto dokumentasi bergantian di kiri, judul + isi berita di kanan." ; pilihan "Per halaman" kemudian diganti revisi pengguna: "teks di sebelah tampil menjadi teks bergulir dari atas ke bawah, durasi gulir perkirakan membaca cepat seseorang sesuaikan dengan panjang teks berita", "jam di sebelah kanan tambah detik dengan animasi teks pergantian yang keren", dan "mouse tetap tampil namun jika tidak ada aksi beberapa detik hilang".

**FINISH:** "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance"
