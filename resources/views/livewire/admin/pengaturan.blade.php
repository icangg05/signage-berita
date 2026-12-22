@php
    // Judul dan keterangan tiap menu; kunci isian per menu ada di Pengaturan::KELOMPOK.
    $menu = [
        'pemutaran' => ['Pemutaran', 'Urutan tiap berita di layar: poster dan judul besar, lalu isi berita yang bergulir pelan dari atas ke bawah.'],
        'penarikan' => ['Penarikan berita', 'Bila semua API gagal, layar tetap memutar berita dan gambar yang sudah tersimpan.'],
        'layar' => ['Layar', 'Susunan panel video wall. Judul dan baris isi diselaraskan ke kisi panel supaya bezel tidak memotong huruf saat teks diam.'],
    ];

    // Satuan dan keterangan tiap isian.
    $keteranganIsian = [
        'jumlah_berita' => ['berita', 'Berita terbaru yang diputar bergantian.'],
        'durasi_sampul_detik' => ['detik', 'Lama poster dan judul besar tampil sebelum isi berita.'],
        'kecepatan_baca_kpm' => ['kata/menit', 'Membaca cepat orang dewasa sekitar 250 kata/menit. Lama gulir = jumlah kata ÷ kecepatan ini; makin kecil, makin pelan isi bergulir.'],
        'gulir_min_detik' => ['detik', 'Berita pendek tetap tampil selama ini.'],
        'gulir_maks_detik' => ['detik', 'Berita yang sangat panjang bergulir lebih cepat supaya selesai dalam batas ini.'],
        'ganti_foto_detik' => ['detik', 'Foto dokumentasi di sisi kiri berganti setiap selang ini.'],
        'interval_sinkron_menit' => [null, 'Penarikan jatuh tepat di jam dinding WITA. 5 menit: xx.00, xx.05, xx.10, dan seterusnya. 15 menit: xx.00, xx.15, xx.30, xx.45. 30 menit: xx.00 dan xx.30. 1 jam: setiap pergantian jam.'],
        'api_utama' => [null, 'Daftar berita format WordPress, misalnya '.\App\Support\Pengaturan::API_BAWAAN.'.'],
        'api_cadangan' => [null, 'Boleh kosong. Dipakai bila API utama gagal, misalnya saat server diblokir Cloudflare. Jawabannya boleh berupa daftar berita atau objek yang menyimpan daftar di "data".'],
        'panel_kolom' => ['panel', 'Jumlah panel dari kiri ke kanan.'],
        'panel_baris' => ['panel', 'Jumlah panel dari atas ke bawah.'],
        'tanpa_bezel' => [null, 'Untuk layar LED tanpa sambungan antarpanel. Susunan panel di atas diabaikan.'],
        'garis_kalibrasi' => [null, 'Menampilkan garis panel kuning dan lingkaran uji di layar. Matikan lagi setelah selesai.'],
    ];
@endphp

<div class="grid gap-6">
    <div>
        <h1 class="text-2xl font-bold text-kota">Pengaturan</h1>
        <p class="bantuan">Perubahan sampai ke layar dalam 30 detik tanpa memuat ulang halaman layar.</p>
    </div>

    <nav aria-label="Menu pengaturan" class="flex flex-wrap gap-x-1 border-b border-garis">
        @foreach (\App\Support\Pengaturan::KELOMPOK as $slug => $kunciMenu)
            @php($adaGalat = $errors->hasAny(array_map(fn (string $kunci): string => "isian.{$kunci}", $kunciMenu)))
            <button type="button" wire:key="menu-{{ $slug }}" wire:click="$set('bagian', '{{ $slug }}')"
                @if ($bagian === $slug) aria-current="true" @endif
                @class([
                    '-mb-px inline-flex items-center gap-2 border-b-2 px-4 py-2.5 font-semibold focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-aksi',
                    'border-aksi text-kota' => $bagian === $slug,
                    'border-transparent text-redup hover:text-kota' => $bagian !== $slug,
                ])>
                {{ $menu[$slug][0] }}
                @if ($adaGalat)
                    <span class="size-2 rounded-full bg-gagal" aria-hidden="true"></span>
                    <span class="sr-only">(ada isian yang salah)</span>
                @endif
            </button>
        @endforeach
    </nav>

    <form wire:submit="simpan" class="grid gap-6">
        <fieldset class="kartu grid gap-5 p-6" wire:key="menu-isi-{{ $bagian }}">
            <legend class="float-left mb-1 w-full">
                <span class="block text-lg font-bold text-kota">{{ $menu[$bagian][0] }}</span>
                <span class="bantuan block">{{ $menu[$bagian][1] }}</span>
            </legend>

            <div class="grid gap-5 sm:grid-cols-2">
                @foreach (\App\Support\Pengaturan::KELOMPOK[$bagian] as $kunci)
                    @php([$satuan, $bantuan] = $keteranganIsian[$kunci])
                    @php($nama = "isian.{$kunci}")
                    @if (is_bool(\App\Support\Pengaturan::BAWAAN[$kunci]))
                        <div wire:key="isian-{{ $kunci }}" class="sm:col-span-2">
                            <label class="flex items-start gap-3">
                                <input type="checkbox" wire:model="{{ $nama }}" class="mt-1 size-4 accent-aksi" aria-describedby="bantuan-{{ $kunci }}">
                                <span>
                                    <span class="font-semibold">{{ $label[$kunci] }}</span>
                                    <span id="bantuan-{{ $kunci }}" class="bantuan mt-0.5 block">{{ $bantuan }}</span>
                                </span>
                            </label>
                            @error($nama) <p class="pesan-galat">{{ $message }}</p> @enderror
                        </div>
                    @elseif ($kunci === 'interval_sinkron_menit')
                        <div wire:key="isian-{{ $kunci }}" class="sm:col-span-2">
                            <label for="{{ $kunci }}" class="font-semibold">{{ $label[$kunci] }}</label>
                            <select id="{{ $kunci }}" wire:model="{{ $nama }}" class="isian mt-1.5 w-40"
                                aria-describedby="bantuan-{{ $kunci }}" @error($nama) aria-invalid="true" @enderror>
                                @foreach (\App\Support\Pengaturan::PILIHAN_INTERVAL as $menit => $teks)
                                    <option value="{{ $menit }}" wire:key="interval-{{ $menit }}">{{ $teks }}</option>
                                @endforeach
                            </select>
                            <p id="bantuan-{{ $kunci }}" class="bantuan">{{ $bantuan }}</p>
                            @error($nama) <p class="pesan-galat">{{ $message }}</p> @enderror
                        </div>
                    @elseif (in_array($kunci, ['api_utama', 'api_cadangan'], true))
                        <div wire:key="isian-{{ $kunci }}" class="sm:col-span-2">
                            <label for="{{ $kunci }}" class="font-semibold">{{ $label[$kunci] }}</label>
                            <div class="mt-1.5 flex flex-wrap gap-2">
                                <input type="url" id="{{ $kunci }}" wire:model.blur="{{ $nama }}" inputmode="url" spellcheck="false"
                                    class="isian min-w-0 flex-1 basis-80" aria-describedby="bantuan-{{ $kunci }}"
                                    @error($nama) aria-invalid="true" @enderror>
                                <button type="button" class="tombol-kedua" wire:click="cekKoneksi('{{ $kunci }}')" wire:loading.attr="disabled" wire:target="cekKoneksi('{{ $kunci }}')">
                                    <span wire:loading.remove wire:target="cekKoneksi('{{ $kunci }}')">Cek koneksi</span>
                                    <span wire:loading wire:target="cekKoneksi('{{ $kunci }}')">Menghubungi…</span>
                                </button>
                            </div>
                            <p id="bantuan-{{ $kunci }}" class="bantuan">{{ $bantuan }}</p>
                            @isset($hasilCek[$kunci])
                                <p role="status" @class(['mt-1.5 text-sm font-semibold', 'text-berhasil' => $hasilCek[$kunci][0], 'text-gagal' => ! $hasilCek[$kunci][0]])>{{ $hasilCek[$kunci][1] }}</p>
                            @endisset
                            @error($nama) <p class="pesan-galat">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <div wire:key="isian-{{ $kunci }}">
                            <label for="{{ $kunci }}" class="font-semibold">{{ $label[$kunci] }}</label>
                            <div class="mt-1.5 flex items-center gap-2">
                                <input type="number" id="{{ $kunci }}" wire:model="{{ $nama }}" inputmode="numeric" step="1" class="isian w-28"
                                    aria-describedby="bantuan-{{ $kunci }}" @error($nama) aria-invalid="true" @enderror>
                                <span class="text-redup">{{ $satuan }}</span>
                            </div>
                            <p id="bantuan-{{ $kunci }}" class="bantuan">{{ $bantuan }}</p>
                            @error($nama) <p class="pesan-galat">{{ $message }}</p> @enderror
                        </div>
                    @endif
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-garis pt-5">
                <button type="button" class="tombol-kedua" wire:click="aturUlang('{{ $bagian }}')" wire:loading.attr="disabled" wire:target="aturUlang">
                    Reset ke bawaan
                </button>
                <p class="text-sm text-redup">Mengisi menu {{ $menu[$bagian][0] }} dengan nilai bawaan. Belum tersimpan sampai menekan "Simpan pengaturan".</p>
            </div>
        </fieldset>

        <div class="sticky bottom-0 -mx-6 flex flex-wrap items-center gap-4 border-t border-garis bg-krem px-6 py-4">
            <button type="submit" class="tombol" wire:loading.attr="disabled" wire:target="simpan">Simpan pengaturan</button>
            @if ($disimpanPada)
                <p role="status" class="font-semibold text-berhasil">Tersimpan pukul {{ $disimpanPada }} WITA.</p>
            @elseif ($errors->isNotEmpty())
                <p role="alert" class="font-semibold text-gagal">Belum tersimpan. Periksa isian yang ditandai merah.</p>
            @elseif ($direset)
                <p role="status" class="font-semibold text-kota">Menu {{ $menu[$direset][0] }} kembali ke nilai bawaan. Tekan "Simpan pengaturan" untuk menerapkan.</p>
            @endif
        </div>
    </form>
</div>
