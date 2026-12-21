<div class="grid gap-6">
    <div>
        <h1 class="text-2xl font-bold text-kota">Berita</h1>
        <p class="bantuan max-w-3xl">
            Layar memutar {{ $jumlahBerita }} berita terbaru yang tidak disembunyikan. Berita yang disembunyikan tetap
            tersembunyi walaupun ditarik ulang; layar melewatinya dalam 30 detik.
        </p>
    </div>

    @if ($daftar->isEmpty())
        <p class="kartu px-5 py-4 text-redup">Belum ada berita. Tekan "Tarik berita sekarang" di Beranda.</p>
    @else
        <ul class="kartu divide-y divide-krem-tua">
            @foreach ($daftar as $berita)
                @php($diLayar = $idTayang->has($berita->id))
                <li wire:key="berita-{{ $berita->id }}" @class(['flex items-center gap-4 px-5 py-3', 'bg-krem/60' => ! $berita->tampil])>
                    @if ($berita->alamatSampul())
                        <img src="{{ $berita->alamatSampul() }}" alt="" loading="lazy" @class(['h-16 w-13 shrink-0 rounded-sudut object-cover', 'opacity-40 grayscale' => ! $berita->tampil])>
                    @else
                        <span class="h-16 w-13 shrink-0 rounded-sudut bg-krem-tua"></span>
                    @endif

                    <div class="min-w-0 flex-1">
                        <p @class(['font-semibold leading-snug', 'text-redup line-through decoration-1' => ! $berita->tampil])>{{ $berita->judul }}</p>
                        <p class="mt-0.5 text-sm text-redup tabular-nums">
                            {{ $berita->terbit_at->timezone('Asia/Makassar')->locale('id')->translatedFormat('j F Y, H.i') }} WITA
                            · {{ $berita->jumlah_kata }} kata · {{ count($berita->foto ?? []) }} foto
                        </p>
                    </div>

                    <span @class([
                        'hidden shrink-0 rounded-sudut px-2 py-0.5 text-xs font-bold tracking-wide uppercase sm:inline-block',
                        'bg-kota text-white' => $diLayar,
                        'bg-krem-tua text-redup' => ! $diLayar,
                    ])>{{ $diLayar ? 'Di layar' : ($berita->tampil ? 'Antre' : 'Disembunyikan') }}</span>

                    <button type="button" role="switch" aria-checked="{{ $berita->tampil ? 'true' : 'false' }}"
                        aria-label="Tampilkan di layar: {{ $berita->judul }}"
                        wire:click="alihTampil({{ $berita->id }})" wire:loading.attr="disabled" wire:target="alihTampil({{ $berita->id }})"
                        @class([
                            'relative h-7 w-12 shrink-0 rounded-full transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksi',
                            'bg-aksi' => $berita->tampil,
                            'bg-garis' => ! $berita->tampil,
                        ])>
                        <span @class([
                            'absolute top-1 size-5 rounded-full bg-white shadow transition-[left]',
                            'left-6' => $berita->tampil,
                            'left-1' => ! $berita->tampil,
                        ])></span>
                    </button>
                </li>
            @endforeach
        </ul>
    @endif
</div>
