@props(['status'])
{{-- Lencana hasil penarikan (berhasil, gagal, berjalan) atau koneksi video wall (terhubung, terputus). --}}
@php
    $tampilan = match ($status) {
        \App\Models\SinkronLog::BERHASIL => ['Berhasil', 'bg-berhasil-latar text-berhasil'],
        \App\Models\SinkronLog::GAGAL => ['Gagal', 'bg-gagal-latar text-gagal'],
        'terhubung' => ['Terhubung', 'bg-berhasil-latar text-berhasil'],
        'terputus' => ['Terputus', 'bg-gagal-latar text-gagal'],
        default => ['Berjalan', 'bg-krem-tua text-kota'],
    };
@endphp
<span {{ $attributes->class(['inline-block shrink-0 rounded-sudut px-2 py-0.5 text-xs font-bold tracking-wide whitespace-nowrap uppercase', $tampilan[1]]) }}>{{ $tampilan[0] }}</span>
