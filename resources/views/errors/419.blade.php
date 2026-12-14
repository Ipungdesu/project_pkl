@extends('errors.layout')

@section('code', '419')
@section('heading', 'Sesi kedaluwarsa')
@section('description', 'Sesi kamu sudah berakhir. Muat ulang halaman, lalu coba lagi.')

@section('primary_action')
    <a class="button button-primary" href="" onclick="window.location.reload(); return false;">
        Muat ulang halaman
    </a>
@endsection
