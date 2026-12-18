@extends('errors.layout')

@section('title', '503 - Sedang Dalam Pemeliharaan')
@section('code', '503')
@section('message', 'Sedang Dalam Pemeliharaan')
@section('description', 'Sistem sedang dalam pemeliharaan atau pembaruan. Silakan kembali beberapa saat lagi.')

@section('icon')
<flux:icon.wrench-screwdriver class="w-24 h-24 text-blue-500/80 mb-6" />
@endsection
