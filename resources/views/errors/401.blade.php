@extends('errors::layout')

@section('judul', 'Perlu masuk dulu')
@section('kode', '401')

@section('pesan')
    Halaman ini hanya untuk operator layar. Masuk dengan akun admin untuk melanjutkan.
@endsection

@section('tindakan')
    <a class="tombol" href="{{ route('admin.masuk') }}">Masuk ke panel admin</a>
    <a class="tombol tombol-kedua" href="{{ route('layar') }}">Buka layar berita</a>
@endsection
