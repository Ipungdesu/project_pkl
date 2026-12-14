@extends('errors.layout')

@section('code', '429')
@section('heading', 'Terlalu banyak permintaan')
@section('description', 'Kami menerima banyak permintaan saat ini. Tunggu sebentar, lalu coba lagi.')

@section('primary_action')
    <a class="button button-primary" href="{{ url('/') }}">Kembali ke Beranda</a>
@endsection
