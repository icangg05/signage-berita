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
                    <p class="bantuan">Paling sedikit 8 karakter.</p>
                @endif
                @error($nama) <p id="galat-{{ $nama }}" class="pesan-galat">{{ $message }}</p> @enderror
            </div>
        @endforeach

        <div>
            <button type="submit" class="tombol" wire:loading.attr="disabled">Simpan kata sandi</button>
        </div>
    </form>
</div>
