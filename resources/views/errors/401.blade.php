@extends('errors.layout')

@section('title', '401 - Tidak Terautentikasi')
@section('code', '401')
@section('message', 'Tidak Terautentikasi')
@section('description', 'Silakan login terlebih dahulu untuk mengakses halaman ini.')

@section('icon')
<flux:icon.user-circle class="w-24 h-24 text-amber-500/80 mb-6" />
@endsection
