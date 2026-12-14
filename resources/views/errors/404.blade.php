@extends('errors.layout')

@section('code', '404')
@section('heading', 'Halaman tidak ditemukan')
@section('description', 'Alamat yang kamu buka mungkin kurang tepat atau halamannya sudah dipindahkan.')

@section('primary_action')
    <a class="button button-primary" href="{{ url('/') }}">Kembali ke Beranda</a>
@endsection
