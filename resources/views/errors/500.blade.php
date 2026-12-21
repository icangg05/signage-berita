@extends('errors::layout')

@section('judul', 'Terjadi gangguan di server')
@section('kode', '500')
@section('coba-lagi', '30')

@section('pesan')
    Sistem layar berita sedang bermasalah. Bila halaman ini tetap muncul setelah dicoba lagi, hubungi operator Command Center.
@endsection
