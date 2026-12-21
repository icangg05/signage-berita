@extends('errors::layout')

@section('judul', 'Akses ditolak')
@section('kode', '403')

@section('pesan')
    Akun Anda tidak punya izin membuka halaman ini. Hubungi operator Command Center bila Anda memerlukannya.
@endsection

@section('tindakan')
    <a class="tombol" href="{{ route('layar') }}">Buka layar berita</a>
    <a class="tombol tombol-kedua" href="{{ route('admin.beranda') }}">Panel admin</a>
@endsection
