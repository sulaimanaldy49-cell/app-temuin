@extends('layouts.app')
@section('title', 'Login Admin')
@section('content')
<div class="flex min-h-[calc(100vh-12rem)] items-center justify-center px-4 py-12">
    <div class="w-full max-w-md space-y-6 rounded-2xl border border-[#D4E1CB] bg-white p-8">
        <img src="{{ asset('assets/aistudio/Logo_Temuin_Hijau_Kuning_dengan_Ikon_Paket_edb508d0.png') }}" alt="TEMUIN" class="h-11 w-auto">
        <div><h1 class="font-display text-2xl font-extrabold">{{ $needsBootstrap ? 'Aktivasi Akun Admin Utama' : 'Login Admin TEMUIN' }}</h1><p class="mt-2 text-sm text-[#5D6E58]">{{ $needsBootstrap ? 'Akun admin belum diaktivasi. Gunakan email admin yang sudah disiapkan untuk membuat kata sandi.' : 'Masuk untuk mengelola laporan, klaim, pencocokan, dan serah terima.' }}</p></div>
        @if ($errors->any())<x-alert type="error">{{ $errors->first() }}</x-alert>@endif