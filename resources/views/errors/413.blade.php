@extends('errors::layout')

@section('judul', 'Data terlalu besar')
@section('kode', '413')

@section('pesan')
    Data yang dikirim melebihi batas yang diterima server. Perkecil berkas atau kirim lebih sedikit data, lalu coba lagi.
@endsection

@section('tindakan')
    <a class="tombol" href="{{ url()->previous() }}">Kembali ke halaman sebelumnya</a>
    <a class="tombol tombol-kedua" href="{{ route('admin.beranda') }}">Panel admin</a>
@endsection
