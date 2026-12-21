@extends('errors::layout')

@section('judul', 'Sesi sudah habis')
@section('kode', '419')

@section('pesan')
    Halaman terlalu lama dibiarkan terbuka sehingga sesinya kedaluwarsa. Buka lagi halamannya, lalu ulangi langkah terakhir.
@endsection

@section('tindakan')
    <a class="tombol" href="{{ url()->previous() }}">Buka lagi halaman tadi</a>
    <a class="tombol tombol-kedua" href="{{ route('admin.masuk') }}">Halaman masuk</a>
@endsection
