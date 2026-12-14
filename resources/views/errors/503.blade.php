@extends('errors.layout')

@section('code', '503')
@section('heading', 'Sedang dalam pemeliharaan')
@section('description', 'Kami sedang melakukan pemeliharaan dan akan segera kembali.')

@section('primary_action')
    <a class="button button-primary" href="{{ url('/') }}">Kembali ke Beranda</a>
@endsection
