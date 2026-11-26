@extends('layouts.panel.main')

@section('title', 'Notifikasi Pemilik - Kos Azelia')

@section('content')
{{-- ===== BAGIAN: GAYA KHUSUS HALAMAN NOTIFIKASI (MEMAKAI VARIABEL panel.css) ===== --}}
<style>
    .notif-tab-btn {
        min-height: 60px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .notif-aksi-btn {
        min-height: 60px;
    }

    .notif-card {
        display: block;
        border: 1px solid var(--border-color, #dee2e6);
        background-color: var(--bg-card, #ffffff);
        color: var(--text-main, #212529);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .notif-card:hover {
        transform: translateY(-2px);
        color: var(--text-main, #212529);
    }

    .notif-card-belum-dibaca {
        border-left: 6px solid var(--primary-color, #0d6efd);
    }

    .notif-ikon-kotak {
        width: 52px;
        height: 52px;
        min-width: 52px;
        border-radius: 14px;
        background-color: var(--bg-soft, #f8f9fa);
        color: var(--primary-color, #0d6efd);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1.15rem;
    }
</style>

{{-- ===== BAGIAN: HEADER DAN TOMBOL AKSI ATAS ===== --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Notifikasi Pemilik</h2>
        <p class="text-muted fs-5 mb-0">
            Pantau catatan pembayaran, penghuni, tambahan waktu, dan pengingat berkala.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('pemilik.notifikasi.pengaturan') }}" class="btn btn-outline-secondary btn-lg rounded-pill px-4 fw-bold notif-tab-btn">
            Pengaturan Notifikasi
        </a>
        @if($jumlahBelumDibaca > 0)
            <form action="{{ route('pemilik.notifikasi.baca_semua') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-primary btn-lg rounded-pill px-4 fw-bold notif-aksi-btn">
                    Tandai Semua Sudah Dibaca
                </button>
            </form>
        @endif
    </div>
</div>

{{-- ===== BAGIAN: PESAN FLASH ===== --}}
@if(session('sukses'))
    <div class="alert alert-success fs-5 rounded-4 mb-4">{{ session('sukses') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger fs-5 rounded-4 mb-4">{{ session('error') }}</div>
@endif

{{-- ===== BAGIAN: TAB FILTER SEMUA & BELUM DIBACA ===== --}}
<div class="d-flex flex-wrap gap-3 mb-4">
    <a href="{{ route('pemilik.notifikasi', ['tab' => 'semua']) }}"
       class="btn btn-lg rounded-pill px-4 fw-bold notif-tab-btn {{ $tab === 'semua' ? 'btn-primary' : 'btn-outline-primary' }}">
        Semua
    </a>
    <a href="{{ route('pemilik.notifikasi', ['tab' => 'belum_dibaca']) }}"
       class="btn btn-lg rounded-pill px-4 fw-bold notif-tab-btn {{ $tab === 'belum_dibaca' ? 'btn-primary' : 'btn-outline-primary' }}">
        Belum dibaca
        @if($jumlahBelumDibaca > 0)
            <span class="badge bg-danger ms-2">{{ $jumlahBelumDibaca > 9 ? '9+' : $jumlahBelumDibaca }}</span>
        @endif
    </a>
</div>

{{-- ===== BAGIAN: DAFTAR KARTU NOTIFIKASI ===== --}}
@php
    $labelIkon = [
        'pembayaran_tercatat' => 'RP',
        'pembayaran_dibatalkan' => 'BTL',
        'penghuni_masuk_keluar' => 'PNG',
        'tambahan_waktu' => 'WKT',
        'pengingat_rekap' => 'RKP',
        'pengingat_tunggakan' => 'TGG',
    ];
@endphp

@if($notifikasis->isEmpty())
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-light">
        <p class="fs-4 fw-semibold text-muted mb-0">Belum ada notifikasi.</p>
    </div>
@else
    <div class="d-flex flex-column gap-3">
        @foreach($notifikasis as $item)
            @php
                $data = (array) $item->data;
                $kategori = (string) ($data['kategori'] ?? 'umum');
                $judul = (string) ($data['judul'] ?? 'Pemberitahuan');
                $pesan = (string) ($data['pesan'] ?? '');
                $belumDibaca = $item->read_at === null;
                $ikonTeks = $labelIkon[$kategori] ?? 'INF';
                $waktuJakarta = $item->created_at->timezone('Asia/Jakarta')->locale('id');
            @endphp

            <a href="{{ route('pemilik.notifikasi.buka', $item->id) }}"
               class="card shadow-sm rounded-4 p-4 text-decoration-none notif-card {{ $belumDibaca ? 'notif-card-belum-dibaca' : '' }}">
                <div class="d-flex align-items-start gap-3">
                    <div class="notif-ikon-kotak">{{ $ikonTeks }}</div>
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                            <span class="fs-5 {{ $belumDibaca ? 'fw-bold text-primary' : 'fw-semibold' }}">
                                {{ $judul }}
                                @if($belumDibaca)
                                    <span class="badge bg-primary ms-2">Baru</span>
                                @endif
                            </span>
                            <span class="text-muted fs-6">
                                {{ $waktuJakarta->diffForHumans() }} ({{ $waktuJakarta->translatedFormat('d M Y, H:i') }} WIB)
                            </span>
                        </div>
                        <p class="fs-5 mb-0 {{ $belumDibaca ? 'fw-bold' : '' }}">
                            {{ $pesan }}
                        </p>
                    </div>
                </div>
            </a>
        @endforeach
    </div>

    {{-- ===== BAGIAN: PAGINASI NOTIFIKASI ===== --}}
    <div class="mt-4">
        {{ $notifikasis->links() }}
    </div>
@endif
@endsection