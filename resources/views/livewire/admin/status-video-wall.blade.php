{{-- Di-poll tiap 5 detik, jadi keadaan berganti sendiri tanpa muat ulang halaman. --}}
<div class="kartu p-5" wire:poll.5s>
    <dt class="text-sm font-semibold text-redup">Video wall</dt>
    @if ($alamatAktif->isNotEmpty())
        <dd class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xl font-bold text-kota">
            <x-admin.status status="terhubung" />
            <span class="whitespace-nowrap tabular-nums">{{ $alamatAktif->count() }} layar</span>
        </dd>
        {{-- Paling banyak dua alamat di kartu; selebihnya di popover, supaya tinggi kartu tetap. --}}
        @if ($alamatLainnya)
            <dd class="bantuan">
                Dari alamat {{ $alamatDiKartu->join(', ') }}, dan
                <button type="button" popovertarget="alamat-layar"
                    class="font-semibold text-aksi underline-offset-2 [anchor-name:--alamat-layar] hover:underline">{{ $alamatLainnya }} lainnya</button>.
                <div id="alamat-layar" popover
                    class="popover-jangkar w-max max-w-72 rounded-sudut border border-garis bg-white p-3 text-kota shadow-lg [position-anchor:--alamat-layar]">
                    <p class="text-xs font-semibold text-redup">Semua layar terhubung ({{ $alamatAktif->count() }})</p>
                    <ul class="mt-1.5 grid gap-1 text-sm tabular-nums">
                        @foreach ($alamatAktif as $alamat)
                            <li wire:key="alamat-{{ $alamat }}">{{ $alamat }}</li>
                        @endforeach
                    </ul>
                </div>
            </dd>
        @else
            <dd class="bantuan">Dari alamat {{ $alamatDiKartu->join(', ') }}.</dd>
        @endif
    @elseif ($layarTerakhir)
        {{-- Susunannya sama dengan keadaan terhubung: lencana dan waktu terakhir terhubung di satu baris. --}}
        <dd class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xl font-bold text-kota">
            <x-admin.status status="terputus" />
            <span class="whitespace-nowrap tabular-nums">{{ $layarTerakhir['terakhir']->timezone('Asia/Makassar')->format('H.i') }} WITA</span>
        </dd>
        <dd class="bantuan line-clamp-2">Terakhir terhubung dari alamat {{ $layarTerakhir['ip'] }}.</dd>
    @else
        <dd class="mt-1 text-xl font-bold text-kota">Belum pernah terhubung</dd>
        <dd class="bantuan">Buka alamat layar di Chrome PC video wall.</dd>
    @endif
</div>
