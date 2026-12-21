{{-- Kerangka panel admin layar: pita navy berisi merek, menu, Buka layar, dan akun; isi di atas kertas krem. --}}
@php
    $menu = [
        ['label' => 'Beranda', 'rute' => 'admin.beranda'],
        ['label' => 'Berita', 'rute' => 'admin.berita'],
        ['label' => 'Pengaturan', 'rute' => 'admin.pengaturan'],
        ['label' => 'Kata sandi', 'rute' => 'admin.sandi'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Admin' }} · Admin Layar {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="/image/lambang-kota-kendari.png">
    <link rel="preload" href="/fonts/exo-2/exo-2-latin.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="min-h-screen bg-krem font-sans text-tinta antialiased">
    <header class="bg-kota text-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-8 gap-y-3 px-6 py-3">
            <a href="{{ route('admin.beranda') }}" wire:navigate class="flex items-center gap-3">
                <img src="/image/lambang-kota-kendari.png" alt="" class="h-9 w-auto">
                <span class="leading-tight">
                    <span class="block font-bold tracking-wide uppercase">Layar Berita</span>
                    <span class="block text-sm text-aksi-terang">Command Center Kota Kendari</span>
                </span>
            </a>

            <nav aria-label="Menu admin" class="flex flex-wrap gap-1">
                @foreach ($menu as $item)
                    @php($aktif = request()->routeIs($item['rute']))
                    <a
                        href="{{ route($item['rute']) }}"
                        wire:navigate
                        @class([
                            'rounded-sudut px-3 py-1.5 font-semibold',
                            'bg-kota-tekan text-white' => $aktif,
                            'text-aksi-terang hover:text-white' => ! $aktif,
                        ])
                        @if ($aktif) aria-current="page" @endif
                    >{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-4">
                <a href="{{ route('layar') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 font-semibold text-sorot hover:underline">Buka layar <x-admin.ikon-tab-baru /><span class="sr-only">(tab baru)</span></a>
                <span class="text-sm text-aksi-terang">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('admin.keluar') }}">
                    @csrf
                    <button type="submit" class="rounded-sudut border border-white/30 px-3 py-1 text-sm font-semibold hover:border-white">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-6 py-8">
        {{ $slot }}
    </main>
</body>
</html>
