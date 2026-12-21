@extends('errors::layout')

@section('judul', 'Terlalu banyak permintaan')
@section('kode', '429')
@section('coba-lagi', (string) max(5, min(300, (int) (isset($exception) && method_exists($exception, 'getHeaders') ? ($exception->getHeaders()['Retry-After'] ?? 60) : 60))))

@section('pesan')
    Ada terlalu banyak percobaan dalam waktu singkat. Tunggu sebentar; halaman ini dibuka lagi sendiri.
@endsection
