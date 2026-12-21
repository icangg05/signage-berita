@extends('errors::layout')

@section('judul', 'Halaman tidak ditemukan')
@section('kode', '404')

@section('pesan')
    Alamat <b>{{ \Illuminate\Support\Str::limit('/'.ltrim(request()->path(), '/'), 60) }}</b> tidak ada di sistem layar berita. Periksa kembali alamatnya, atau buka salah satu halaman di bawah.
@endsection

@section('tindakan')
    <a class="tombol" href="{{ route('layar') }}">Buka layar berita</a>
    <a class="tombol tombol-kedua" href="{{ route('admin.beranda') }}">Panel admin</a>
@endsection
