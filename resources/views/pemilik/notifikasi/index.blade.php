{{--
  NAMA FILE: resources/views/pemilik/notifikasi/index.blade.php
  FUNGSI: Menampilkan daftar notifikasi (semua / belum dibaca) untuk pemilik kos.
  HALAMAN: Panel Pemilik - Notifikasi.
  CARA MENGUBAH: Sesuaikan daftar kartu notifikasi atau tombol aksi di sini.
--}}

@extends('layouts.panel.main')

@section('title', 'Notifikasi Pemilik - Kos Azelia')

@section('content')
{{-- ===== BAGIAN: HEADER DAN TOMBOL AKSI ATAS ===== --}}
{{-- Tombol baca semua hanya muncul bila masih ada notifikasi belum dibaca. --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Notifikasi Pemilik</h2>
        <p class="text-muted fs-5 mb-0">
            Pantau catatan pembayaran, penghuni, tambahan waktu, dan pengingat berkala.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('pemilik.notifikasi.pengaturan') }}" class="btn btn-outline-secondary btn-lg rounded-pill px-4 fw-bold notif-btn-60">
            Pengaturan Notifikasi
        </a>
        @if($jumlahBelumDibaca > 0)
            <form action="{{ route('pemilik.notifikasi.baca_semua') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-primary btn-lg rounded-pill px-4 fw-bold notif-btn-60">
                    Tandai Semua Sudah Dibaca
                </button>
            </form>
        @endif
    </div>
</div>

{{-- Tab menentukan query notifikasi yang diambil oleh controller. --}}
<div class="d-flex flex-wrap gap-3 mb-4">
    <a href="{{ route('pemilik.notifikasi', ['tab' => 'semua']) }}"
       class="btn btn-lg rounded-pill px-4 fw-bold notif-btn-60 {{ $tab === 'semua' ? 'btn-primary' : 'btn-outline-primary' }}">
        Semua
    </a>
    <a href="{{ route('pemilik.notifikasi', ['tab' => 'belum_dibaca']) }}"
       class="btn btn-lg rounded-pill px-4 fw-bold notif-btn-60 {{ $tab === 'belum_dibaca' ? 'btn-primary' : 'btn-outline-primary' }}">
        Belum dibaca
        @if($jumlahBelumDibaca > 0)
            <span class="badge bg-danger ms-2">{{ $jumlahBelumDibaca > 9 ? '9+' : $jumlahBelumDibaca }}</span>
        @endif
    </a>
</div>

{{-- Kategori dipakai untuk memilih kode ikon singkat pada setiap kartu. --}}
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
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white">
        <p class="fs-4 fw-semibold text-muted mb-0">Belum ada notifikasi.</p>
    </div>
@else
    <div class="d-flex flex-column gap-3">
        {{-- Data payload disimpan sebagai JSON dan dibaca per item. --}}
        @foreach($notifikasis as $item)
            @php
                $data = (array) $item->data;
                $kategori = (string) ($data['kategori'] ?? 'umum');
                $judul = (string) ($data['judul'] ?? 'Pemberitahuan');
                $pesan = (string) ($data['pesan'] ?? '');
                $aksiKedua = is_array($data['aksi_kedua'] ?? null) ? $data['aksi_kedua'] : null;
                $belumDibaca = $item->read_at === null;
                $ikonTeks = $labelIkon[$kategori] ?? 'INF';
                $waktuJakarta = $item->created_at->timezone('Asia/Jakarta')->locale('id');
            @endphp

            <div class="card shadow-sm rounded-4 p-4 notif-kartu-item {{ $belumDibaca ? 'notif-kartu-belum-dibaca' : '' }}">
                <div class="d-flex align-items-start gap-3">
                    <div class="notif-badge-ikon">{{ $ikonTeks }}</div>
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
                        <p class="fs-5 mb-2 {{ $belumDibaca ? 'fw-bold' : '' }}">
                            {{ $pesan }}
                        </p>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <a href="{{ route('pemilik.notifikasi.buka', $item->id) }}"
                               class="btn btn-primary rounded-pill px-4 py-2 fw-bold">
                                Buka
                            </a>
                            @if($aksiKedua && !empty($aksiKedua['label']))
                                <a href="{{ route('pemilik.notifikasi.buka', ['id' => $item->id, 'aksi' => 'kedua']) }}"
                                   class="btn btn-outline-primary rounded-pill px-4 py-2 fw-bold">
                                    {{ $aksiKedua['label'] }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ===== BAGIAN: PAGINASI NOTIFIKASI ===== --}}
    <div class="mt-4">
        {{ $notifikasis->links() }}
    </div>
@endif
@endsection