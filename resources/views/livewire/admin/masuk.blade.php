<div class="kartu p-6">
    <h1 class="text-xl font-bold text-kota">Masuk ke admin layar</h1>
    <p class="bantuan">Atur berita dan pemutaran video wall Command Center.</p>

    <form wire:submit="masuk" class="mt-6 grid gap-4">
        <div>
            <label for="username" class="font-semibold">Nama pengguna</label>
            <input wire:model="username" id="username" type="text" autocomplete="username" autofocus required class="isian mt-1.5"
                @error('username') aria-invalid="true" aria-describedby="galat-username" @enderror>
            @error('username') <p id="galat-username" class="pesan-galat">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="font-semibold">Kata sandi</label>
            <x-admin.isian-sandi wire:model="password" id="password" autocomplete="current-password" required galat="password" />
            @error('password') <p id="galat-password" class="pesan-galat">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-redup">
            <input wire:model="ingat" type="checkbox" class="size-4 accent-aksi">
            Tetap masuk di peramban ini
        </label>

        <button type="submit" class="tombol mt-2" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="masuk">Masuk</span>
            <span wire:loading wire:target="masuk">Memeriksa…</span>
        </button>
    </form>
</div>
