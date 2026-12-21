{{-- Kerangka halaman masuk admin. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Masuk' }} · Admin Layar {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="/image/lambang-kota-kendari.png">
    <link rel="preload" href="/fonts/exo-2/exo-2-latin.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/admin.css'])
</head>
<body class="grid min-h-screen place-items-center bg-kota px-4 py-10 font-sans text-tinta antialiased">
    <main class="w-full max-w-sm">
        <div class="mb-6 flex items-center gap-3 text-white">
            <img src="/image/lambang-kota-kendari.png" alt="Lambang Kota Kendari" class="h-12 w-auto">
            <div class="leading-tight">
                <p class="font-bold tracking-wide uppercase">Layar Berita</p>
                <p class="text-sm text-aksi-terang">Command Center Kota Kendari</p>
            </div>
        </div>

        {{ $slot }}
    </main>
</body>
</html>
