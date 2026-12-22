<div class="grid max-w-lg gap-6">
    <div>
        <h1 class="text-2xl font-bold text-kota">Kata sandi</h1>
        <p class="bantuan">Ganti kata sandi akun {{ auth()->user()->username }}.</p>
    </div>

    @if ($berhasil)
        <p role="status" class="rounded-sudut border border-berhasil/30 bg-berhasil-latar px-4 py-3 font-medium text-berhasil">Kata sandi sudah diganti.</p>
    @endif

    <form wire:submit="simpan" class="kartu grid gap-4 p-6">
        @foreach ([
            'sandiLama' => ['Kata sandi sekarang', 'current-password'],
            'sandiBaru' => ['Kata sandi baru', 'new-password'],
            'ulangiSandi' => ['Ketik ulang kata sandi baru', 'new-password'],
        ] as $nama => [$label, $isiOtomatis])
            <div wire:key="{{ $nama }}">
                <label for="{{ $nama }}" class="font-semibold">{{ $label }}</label>
                <x-admin.isian-sandi wire:model="{{ $nama }}" id="{{ $nama }}" autocomplete="{{ $isiOtomatis }}" :galat="$nama" />
                @if ($nama === 'sandiBaru')
                    {{-- Diperiksa di peramban saat mengetik; pola sama dengan Password::defaults() di AppServiceProvider. --}}
                    <div
                        x-data="{
                            get syarat() {
                                const sandi = $wire.sandiBaru ?? '';

                                return {
                                    panjang: [...sandi].length >= 8,
                                    kapital: /\p{Lu}/u.test(sandi),
                                    kecil: /\p{Ll}/u.test(sandi),
                                    simbol: /[\p{Z}\p{S}\p{P}]/u.test(sandi),
                                };
                            },
                        }"
                    >
                        <p class="bantuan">Kata sandi baru harus memuat:</p>
                        <ul class="mt-1 grid gap-1 text-sm font-medium">
                            @foreach ([
                                'panjang' => 'Paling sedikit 8 karakter',
                                'kapital' => 'Huruf kapital (A–Z)',
                                'kecil' => 'Huruf kecil (a–z)',
                                'simbol' => 'Simbol, misalnya ! # $ % & * ?',
                            ] as $kunci => $teks)
                                <li wire:key="syarat-{{ $kunci }}" class="flex items-center gap-2" x-bind:class="syarat.{{ $kunci }} ? 'text-berhasil' : 'text-gagal'">
                                    <svg x-show="syarat.{{ $kunci }}" x-cloak class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m5 12 5 5L20 7" />
                                    </svg>
                                    <svg x-show="! syarat.{{ $kunci }}" class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M18 6 6 18M6 6l12 12" />
                                    </svg>
                                    <span>{{ $teks }}</span>
                                    <span class="sr-only" x-text="syarat.{{ $kunci }} ? '(terpenuhi)' : '(belum terpenuhi)'"></span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @error($nama) <p id="galat-{{ $nama }}" class="pesan-galat">{{ $message }}</p> @enderror
            </div>
        @endforeach

        <div>
            <button type="submit" class="tombol" wire:loading.attr="disabled">Simpan kata sandi</button>
        </div>
    </form>
</div>
