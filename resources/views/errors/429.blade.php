@extends('errors.layout')

@section('title', '429 - Terlalu Banyak Permintaan')
@section('code', '429')
@section('message', 'Terlalu Banyak Permintaan')
@section('description', 'Anda mengirim terlalu banyak permintaan dalam waktu singkat. Silakan tunggu beberapa saat lalu coba lagi.')

@section('icon')
<flux:icon.bolt-slash class="w-24 h-24 text-rose-500/80 mb-6" />
@endsection
