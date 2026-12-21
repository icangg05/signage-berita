@extends('errors::layout')

@section('judul', 'Permintaan tidak dapat diproses')
@section('kode', isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : '4xx')

@section('pesan')
    Ada yang tidak sesuai dengan permintaan ini. Periksa kembali alamatnya, atau buka salah satu halaman di bawah.
@endsection

@section('tindakan')
    <a class="tombol" href="{{ route('layar') }}">Buka layar berita</a>
    <a class="tombol tombol-kedua" href="{{ route('admin.beranda') }}">Panel admin</a>
@endsection
