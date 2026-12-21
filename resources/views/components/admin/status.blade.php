@props(['status'])
{{-- Lencana hasil penarikan: berhasil, gagal, atau berjalan. --}}
@php
    $tampilan = match ($status) {
        \App\Models\SinkronLog::BERHASIL => ['Berhasil', 'bg-berhasil-latar text-berhasil'],
        \App\Models\SinkronLog::GAGAL => ['Gagal', 'bg-gagal-latar text-gagal'],
        default => ['Berjalan', 'bg-krem-tua text-kota'],
    };
@endphp
<span {{ $attributes->class(['inline-block rounded-sudut px-2 py-0.5 text-xs font-bold tracking-wide uppercase', $tampilan[1]]) }}>{{ $tampilan[0] }}</span>
