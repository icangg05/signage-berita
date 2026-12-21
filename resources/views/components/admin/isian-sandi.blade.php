@props(['galat' => null])

{{--
    Isian kata sandi dengan tombol mata untuk menampilkan atau menyembunyikan isinya.
    Atribut lain (id, wire:model, autocomplete, required) diteruskan ke <input>; `galat` = nama kunci validasi.
--}}
<div x-data="{ tampil: false }" class="relative mt-1.5">
    <input
        {{ $attributes->class(['isian pr-12']) }}
        type="password"
        x-bind:type="tampil ? 'text' : 'password'"
        @if ($galat && $errors->has($galat)) aria-invalid="true" aria-describedby="galat-{{ $galat }}" @endif
    >
    <button
        type="button"
        class="absolute inset-y-0 right-0 grid w-11 place-items-center rounded-r-sudut text-redup hover:text-kota focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-aksi"
        x-on:click="tampil = ! tampil"
        aria-label="Tampilkan kata sandi"
        x-bind:aria-label="tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
        aria-pressed="false"
        x-bind:aria-pressed="tampil.toString()"
        @if ($attributes->has('id')) aria-controls="{{ $attributes->get('id') }}" @endif
    >
        {{-- Mata terbuka: kata sandi sedang disembunyikan, klik untuk menampilkan. --}}
        <svg x-show="! tampil" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
            <circle cx="12" cy="12" r="3" />
        </svg>
        {{-- Mata dicoret: kata sandi sedang tampil, klik untuk menyembunyikan. --}}
        <svg x-show="tampil" x-cloak class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M10.6 5.1A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-2.6 3.6" />
            <path d="M6.6 6.6C3.7 8.5 2 12 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6" />
            <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" />
            <path d="m2 2 20 20" />
        </svg>
    </button>
</div>
