<div class="grid gap-8" wire:poll.30s>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-kota">Beranda</h1>
            <p class="bantuan">Berita ditarik otomatis setiap {{ $interval }}, tepat di jam dinding, dari portal berita Kota Kendari.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <x-admin.tombol-jeda :jeda="$jedaMuatUlang" tunggu="Muat ulang lagi dalam" class="tombol-kedua"
                wire:key="muat-ulang-{{ $muatUlangTerakhir?->getTimestampMs() ?? 'awal' }}"
                wire:click="muatUlangLayar" wire:loading.attr="disabled" wire:target="muatUlangLayar"
                wire:confirm="Muat ulang semua layar sekarang? Tayangan dimulai lagi dari berita pertama.">
                Muat ulang layar
            </x-admin.tombol-jeda>
            <x-admin.tombol-jeda :jeda="$jedaTarik" tunggu="Tarik lagi dalam" class="tombol"
                wire:key="tarik-{{ $tarikMulai ?? 'awal' }}"
                wire:click="tarikSekarang" wire:loading.attr="disabled" wire:target="tarikSekarang">
                <span wire:loading.remove wire:target="tarikSekarang">Tarik berita sekarang</span>
                <span wire:loading wire:target="tarikSekarang">Menarik berita dan gambar…</span>
            </x-admin.tombol-jeda>
        </div>
    </div>

    @if ($hasilTarik)
        <p role="status" @class([
            'rounded-sudut border px-4 py-3 font-medium',
            'border-berhasil/30 bg-berhasil-latar text-berhasil' => $hasilTarik[0],
            'border-gagal/30 bg-gagal-latar text-gagal' => ! $hasilTarik[0],
        ])>{{ $hasilTarik[1] }}</p>
    @endif

    @if ($hasilMuatUlang)
        <p role="status" @class([
            'rounded-sudut border px-4 py-3 font-medium',
            'border-berhasil/30 bg-berhasil-latar text-berhasil' => $hasilMuatUlang[0],
            'border-gagal/30 bg-gagal-latar text-gagal' => ! $hasilMuatUlang[0],
        ])>{{ $hasilMuatUlang[1] }}</p>
    @endif

    <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="kartu p-5">
            <dt class="text-sm font-semibold text-redup">Berita di layar</dt>
            <dd class="mt-1 text-xl font-bold tabular-nums text-kota">{{ $jumlahTayang }} dari {{ $jumlahBerita }} berita</dd>
            <dd class="bantuan">
                {{ $jumlahTersimpan }} tersimpan{{ $jumlahDisembunyikan ? ", {$jumlahDisembunyikan} disembunyikan" : '' }}.
                <a href="{{ route('admin.berita') }}" wire:navigate class="font-semibold text-aksi hover:underline">Atur berita</a>
            </dd>
        </div>

        <div class="kartu p-5">
            <dt class="text-sm font-semibold text-redup">Penarikan terakhir</dt>
            @if ($terakhir)
                <dd class="mt-1 flex items-center gap-2 text-xl font-bold text-kota">
                    <x-admin.status :status="$terakhir->status" />
                    <span class="tabular-nums">{{ $terakhir->mulai_at->timezone('Asia/Makassar')->format('H.i') }} WITA</span>
                </dd>
                <dd class="bantuan">{{ $terakhir->mulai_at->locale('id')->diffForHumans() }}@if ($terakhir->sumber), dari API {{ $terakhir->sumber }}@endif.</dd>
            @else
                <dd class="mt-1 text-xl font-bold text-kota">Belum pernah</dd>
            @endif
        </div>

        <div class="kartu p-5">
            <dt class="text-sm font-semibold text-redup">Penarikan berikutnya</dt>
            <dd class="mt-1 text-xl font-bold tabular-nums text-kota">{{ $berikutnya->format('H.i') }} WITA</dd>
            <dd class="bantuan">
                @if ($terakhirBerhasil)
                    Data layar terakhir diperbarui {{ $terakhirBerhasil->selesai_at->locale('id')->diffForHumans() }}.
                @else
                    Layar belum punya data berita.
                @endif
            </dd>
        </div>

        <livewire:admin.status-video-wall />
    </dl>

    {{-- rekamPratinjau (resources/js/admin.js) merekam kotak pratinjau menjadi MP4; bagiannya wire:ignore agar tidak tersentuh poll. --}}
    <section class="kartu overflow-hidden" aria-labelledby="judul-pratinjau" x-data="rekamPratinjau">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 border-b border-garis px-5 py-3">
            <div>
                <h2 id="judul-pratinjau" class="font-bold text-kota">Pratinjau layar</h2>
                @if ($muatUlangTerakhir)
                    <p class="text-sm text-redup">
                        Muat ulang terakhir diminta
                        <span class="tabular-nums">{{ $muatUlangTerakhir->isToday() ? $muatUlangTerakhir->format('H.i.s') : $muatUlangTerakhir->locale('id')->translatedFormat('j M Y, H.i.s') }} WITA</span>.
                    </p>
                @endif
            </div>
            <div wire:ignore class="flex flex-wrap items-center gap-x-4 gap-y-2">
                {{-- Pilihan sama dengan DURASI_MIN–DURASI_MAKS di resources/js/admin.js; diingat per peramban. --}}
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-redup">
                    Durasi
                    <select x-model.number="durasi" x-bind:disabled="!didukung || sibuk" class="isian w-auto py-1.5 text-sm">
                        @foreach ([20, 30, 40, 50, 60] as $detik)
                            <option value="{{ $detik }}">{{ $detik }} detik</option>
                        @endforeach
                    </select>
                </label>
                <button type="button" class="tombol-kedua py-1.5 text-sm" x-on:click="rekam" x-bind:disabled="!didukung || sibuk"
                    aria-describedby="pesan-rekam">
                    <span x-show="keadaan === 'siap'" x-text="`Rekam video ${durasi} detik`">Rekam video 20 detik</span>
                    <span x-show="keadaan === 'izin'" x-cloak>Pilih "Tab ini" di dialog…</span>
                    <span x-show="keadaan === 'menyiapkan'" x-cloak>Memutar ulang dari berita pertama…</span>
                    <span x-show="keadaan === 'merekam'" x-cloak class="inline-flex items-center gap-2 tabular-nums">
                        <span class="size-2 rounded-full bg-gagal motion-safe:animate-pulse" aria-hidden="true"></span>
                        Merekam… <span x-text="sisa"></span> detik
                    </span>
                </button>
                <a x-show="tautan" x-cloak x-ref="unduh" x-bind:href="tautan" x-bind:download="namaBerkas"
                    class="text-sm font-semibold text-aksi hover:underline">Unduh MP4 lagi</a>
                <a href="{{ route('layar') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-sm font-semibold text-aksi hover:underline">Buka di tab baru <x-admin.ikon-tab-baru /></a>
            </div>
        </div>
        <p id="pesan-rekam" wire:ignore role="status" x-show="pesan || !didukung" x-cloak x-text="pesan || alasan"
            class="border-b border-garis bg-krem px-5 py-2 text-sm text-redup"></p>
        {{-- Halaman layar asli (2560 × 1080) yang diperkecil; berjalan sendiri seperti di video wall. --}}
        <div id="bingkai-pratinjau" wire:ignore x-data="{ skala: 0.3 }" x-init="new ResizeObserver(() => skala = $el.clientWidth / 2560).observe($el)"
            class="relative aspect-[64/27] overflow-hidden bg-kota-tekan">
            <iframe src="{{ route('layar') }}" title="Pratinjau layar video wall" tabindex="-1" loading="lazy"
                class="pointer-events-none absolute top-0 left-0 origin-top-left border-0"
                style="width: 2560px; height: 1080px" x-bind:style="{ transform: `scale(${skala})` }"></iframe>
        </div>
    </section>

    <section class="kartu overflow-hidden" aria-labelledby="judul-riwayat">
        <h2 id="judul-riwayat" class="border-b border-garis px-5 py-3 font-bold text-kota">Riwayat penarikan</h2>
        @if ($riwayat->isEmpty())
            <p class="px-5 py-4 text-redup">Belum ada penarikan.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-krem text-redup">
                        <tr>
                            <th scope="col" class="px-5 py-2 font-semibold">Waktu (WITA)</th>
                            <th scope="col" class="px-5 py-2 font-semibold">Hasil</th>
                            <th scope="col" class="px-5 py-2 font-semibold">API</th>
                            <th scope="col" class="px-5 py-2 text-right font-semibold">Berita</th>
                            <th scope="col" class="px-5 py-2 font-semibold">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-krem-tua">
                        @foreach ($riwayat as $log)
                            <tr wire:key="log-{{ $log->id }}">
                                <td class="px-5 py-2.5 whitespace-nowrap tabular-nums">{{ $log->mulai_at->timezone('Asia/Makassar')->locale('id')->translatedFormat('j M, H.i') }}</td>
                                <td class="px-5 py-2.5"><x-admin.status :status="$log->status" /></td>
                                <td class="px-5 py-2.5 capitalize">{{ $log->sumber ?? '–' }}</td>
                                <td class="px-5 py-2.5 text-right tabular-nums">
                                    @if ($log->status === \App\Models\SinkronLog::BERHASIL)
                                        {{ $log->jumlah_total }} <span class="text-redup">({{ $log->jumlah_baru }} baru)</span>
                                    @else
                                        –
                                    @endif
                                </td>
                                <td class="max-w-md px-5 py-2.5 text-redup">{{ $log->pesan ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
