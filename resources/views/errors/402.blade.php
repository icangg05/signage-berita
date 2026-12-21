@extends('errors::layout')

@section('judul', 'Akses belum tersedia')
@section('kode', '402')

@section('pesan')
    Halaman ini belum bisa dibuka. Hubungi operator Command Center bila Anda memerlukannya.
@endsection

@section('tindakan')
    <a class="tombol" href="{{ route('layar') }}">Buka layar berita</a>
    <a class="tombol tombol-kedua" href="{{ route('admin.beranda') }}">Panel admin</a>
@endsection
