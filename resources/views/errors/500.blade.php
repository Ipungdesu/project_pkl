@extends('errors.layout')

@section('code', '500')
@section('heading', 'Terjadi kesalahan pada server')
@section('description', 'Kami sedang menangani kendala ini. Silakan coba lagi nanti.')

@section('primary_action')
    <a class="button button-primary" href="{{ url('/') }}">Kembali ke Beranda</a>
@endsection
