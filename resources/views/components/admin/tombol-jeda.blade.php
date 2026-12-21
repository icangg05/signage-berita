@props(['jeda' => 0, 'tunggu'])

{{--
    Tombol yang nonaktif selama `jeda` detik sambil menghitung mundur ("{tunggu} 42 detik").
    Jeda dijaga server; hitung mundur ini hanya menampilkannya. Beri wire:key yang berganti setiap jeda baru
    dimulai, supaya hitung mundur ikut mulai ulang.
--}}
<button {{ $attributes->merge(['type' => 'button']) }} @disabled($jeda > 0)
    x-data="{ sisa: {{ (int) $jeda }} }" x-bind:disabled="sisa > 0"
    x-init="const sampai = Date.now() + sisa * 1000; const t = setInterval(() => (sisa = Math.max(0, Math.ceil((sampai - Date.now()) / 1000))) || clearInterval(t), 250)">
    <span x-show="sisa <= 0" @if ($jeda > 0) x-cloak @endif>{{ $slot }}</span>
    <span x-show="sisa > 0" @if ($jeda <= 0) x-cloak @endif class="tabular-nums">{{ $tunggu }} <span x-text="sisa">{{ $jeda }}</span> detik</span>
</button>
