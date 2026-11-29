@extends('layouts.panel.main')

{{--
  NAMA FILE: index.blade.php (Modul Kamar - DITAMBAHKAN TAHAP 9A & REVISI KAMAR 2)
  FUNGSI: Menampilkan halaman Denah dan Data Kamar dengan banner sinkronisasi status serta komponen denah interaktif.
  CARA MENGUBAH: Ubah susunan bagian atau gaya CSS di public/css/denah-kamar.css dan perilaku di public/js/denah-kamar.js.
--}}

@section('title', 'Denah dan Data Kamar - Kos Azelia')

@section('styles')
    {{-- DITAMBAHKAN REVISI KAMAR 2: Muat stylesheet denah interaktif --}}
    <link rel="stylesheet" href="{{ asset('css/denah-kamar.css') }}">
@endsection

@section('content')
{{-- ===== BAGIAN: HEADER DAN TOMBOL TAMBAH ===== --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="fw-bold mb-1">Denah dan Data Kamar</h2>
        <p id="denahSummary" class="text-muted fs-5 mb-0 fw-semibold">
            {{ $kamars->where('status_tampil', 'kosong')->count() }} dari {{ $kamars->count() }} kamar kosong · {{ $kamars->where('status_tampil', 'booking')->count() }} dibooking
        </p>
    </div>
    <a href="{{ route('pengelola.kamar.create') }}" class="btn btn-primary rounded-pill px-4 py-3 fw-bold fs-5">Tambah Kamar</a>
</div>

{{-- ===== BAGIAN: BANNER KETIDAKSESUAIAN STATUS KAMAR (TAHAP 9A) ===== --}}
@if(($jumlahTidakSesuai ?? 0) > 0)
    <div class="alert alert-warning border-warning rounded-4 p-4 mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div class="fs-5 fw-semibold text-dark">
            Ada {{ $jumlahTidakSesuai }} kamar yang statusnya tidak sesuai dengan penghuni.
        </div>
        <a href="{{ route('pengelola.kamar.sinkron') }}" class="btn btn-warning text-dark fw-bold fs-5 rounded-pill px-4 py-3">
            Perbaiki Status Kamar
        </a>
    </div>
@endif

{{-- ===== BAGIAN: KOMPONEN DENAH INTERAKTIF ===== --}}
@include('pengelola.kamar.partials.denah', ['mode' => 'pengelola'])

{{-- ===== BAGIAN: PAYLOAD DATA JSON DENAH ===== --}}
@php
    $payloadDenah = [
        'viewbox' => $viewboxDenah ?? '0 0 560 670',
        'layout' => $layoutDenah ?? [],
        'lantai' => $infoLantaiDenah ?? [],
        'kamars' => $dataKamarDenah ?? [],
        'pilihId' => $pilihId ?? null,
    ];
@endphp
<script id="data-denah" type="application/json">{!! json_encode($payloadDenah, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endsection

@section('scripts')
    {{-- DITAMBAHKAN REVISI KAMAR 2: Muat skrip denah interaktif --}}
    <script src="{{ asset('js/denah-kamar.js') }}"></script>
@endsection