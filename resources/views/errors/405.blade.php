@extends('errors::layout')

@section('judul', 'Cara membuka halaman tidak didukung')
@section('kode', '405')

@section('pesan')
    Halaman ini tidak bisa dibuka dengan cara tersebut. Buka halaman dari tautan atau menu yang tersedia.
@endsection

@section('tindakan')
    <a class="tombol" href="{{ route('layar') }}">Buka layar berita</a>
    <a class="tombol tombol-kedua" href="{{ route('admin.beranda') }}">Panel admin</a>
@endsection
