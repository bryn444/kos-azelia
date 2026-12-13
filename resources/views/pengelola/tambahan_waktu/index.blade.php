@extends('layouts.panel.main')

{{--
  NAMA FILE: index.blade.php (Modul Tambahan Waktu - FILE BARU)
  FUNGSI: Menampilkan riwayat semua tambahan waktu bayar yang pernah diberikan.
  HALAMAN: Panel Pengelola > Lainnya > Riwayat Tambahan Waktu (route pengelola.tambahan_waktu.index).
  CARA MENGUBAH: Ubah kolom tabel di bagian TABEL RIWAYAT. Data $riwayats dikirim oleh TambahanWaktuController@index.
--}}

@section('title', 'Riwayat Tambahan Waktu - Kos Azelia')

@section('content')
{{-- ===== BAGIAN: JUDUL ===== --}}
{{-- Judul dan tautan kembali memudahkan pengelola meninggalkan riwayat. --}}
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <h2 class="fw-bold mb-0">Riwayat Tambahan Waktu Bayar</h2>
    <a href="{{ route('pengelola.lainnya') }}" class="btn btn-outline-secondary btn-lg rounded-pill px-4">Kembali ke Lainnya</a>
</div>

{{-- Tabel menampilkan tanggal, penghuni, tenggat baru, alasan, status, dan pelaku. --}}
<div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
    @if ($riwayats->isEmpty())
        <div class="text-center fs-5 text-muted py-5">Belum ada tambahan waktu yang dicatat.</div>
    @else
        <div class="table-responsive">
            <table class="table align-middle fs-6 mb-0">
                <thead>
                    <tr>
                        <th>Dicatat</th>
                        <th>Penghuni</th>
                        <th>Kamar</th>
                        <th>Tenggat Baru</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- Nilai kosong ditampilkan sebagai tanda "-" agar tabel tetap mudah dibaca. --}}
                    @foreach ($riwayats as $r)
                        <tr>
                            <td>{{ $r->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}</td>
                            <td class="fw-semibold">{{ $r->penghuni?->nama_lengkap ?? '-' }}</td>
                            <td>{{ $r->penghuni?->kamar?->nomor_kamar ?? '-' }}</td>
                            <td>{{ \Carbon\Carbon::parse($r->tanggal_jatuh_tempo_baru)->format('d-m-Y') }}</td>
                            <td>{{ $r->alasan }}</td>
                            <td>
                                @if ($r->is_aktif)
                                    <span class="badge bg-warning text-dark fs-6">Aktif</span>
                                @else
                                    <span class="badge bg-secondary fs-6">Tidak aktif</span>
                                @endif
                            </td>
                            <td>{{ $r->pembuat?->nama_lengkap ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection