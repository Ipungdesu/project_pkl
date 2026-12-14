@extends('errors.layout')

@section('code', '403')
@section('heading', 'Akses ditolak')
@section('description', 'Akunmu belum memiliki izin untuk membuka halaman ini.')

@section('primary_action')
    <a class="button button-primary" href="{{ url('/') }}">Kembali ke Beranda</a>
@endsection
