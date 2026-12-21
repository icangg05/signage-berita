@extends('errors::layout')

@section('judul', 'Terjadi gangguan di server')
@section('kode', isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : '5xx')
@section('coba-lagi', '30')

@section('pesan')
    Sistem layar berita sedang bermasalah. Bila halaman ini tetap muncul setelah dicoba lagi, hubungi operator Command Center.
@endsection
