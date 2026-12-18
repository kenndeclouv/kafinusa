@extends('errors.layout')

@section('title', '419 - Sesi Kedaluwarsa')
@section('code', '419')
@section('message', 'Sesi Kedaluwarsa')
@section('description', 'Sesi halaman Anda telah habis karena terlalu lama tidak aktif. Silakan muat ulang halaman dan coba lagi.')

@section('icon')
<flux:icon.clock class="w-24 h-24 text-orange-500/80 mb-6" />
@endsection
