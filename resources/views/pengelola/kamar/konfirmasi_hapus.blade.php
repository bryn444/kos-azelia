{{--
  NAMA FILE: resources/views/pengelola/kamar/konfirmasi_hapus.blade.php
  FUNGSI: Menampilkan halaman konfirmasi penghapusan kamar di panel pengelola.
  HALAMAN: Panel Pengelola - Hapus Kamar.
  CARA MENGUBAH: Sesuaikan teks peringatan konfirmasi hapus kamar di sini.
--}}

@extends('layouts.panel.main')

{{--
  NAMA FILE: konfirmasi_hapus.blade.php (DITAMBAHKAN TAHAP 8)
  FUNGSI: Halaman konfirmasi sebelum menghapus permanen data kamar beserta seluruh fotonya.
  HALAMAN: Panel Pengelola - Konfirmasi Hapus Kamar.
  CARA MENGUBAH: Sesuaikan teks ringkasan kamar atau label tombol konfirmasi bila diperlukan.
--}}

@section('title', 'Konfirmasi Hapus Kamar - Kos Azelia')

@section('content')
{{-- ===== BAGIAN: KARTU KONFIRMASI HAPUS KAMAR ===== --}}
{{-- Halaman ini menampilkan dampak hapus sebelum POST penghapusan dikirim. --}}
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-7">
        <div class="card border-danger shadow-sm rounded-4 p-4 p-md-5 bg-white">
            <h2 class="fw-bold text-danger mb-3">Konfirmasi Hapus Kamar {{ $kamar->nomor_kamar }}</h2>

            {{-- Peringatan menegaskan bahwa data kamar dan foto tidak dapat dikembalikan. --}}
            <div class="alert alert-danger rounded-4 p-4 mb-4" role="alert">
                <p class="fs-4 fw-bold mb-0">Kamar yang dihapus TIDAK bisa dikembalikan, termasuk foto-fotonya.</p>
            </div>

            {{-- Ringkasan membantu pengelola memeriksa kamar yang akan dihapus. --}}
            <div class="bg-light border rounded-4 p-4 mb-4">
                <h3 class="h5 fw-bold mb-3">Ringkasan Kamar</h3>
                <ul class="list-group list-group-flush bg-transparent fs-5">
                    <li class="list-group-item bg-transparent px-0 d-flex justify-content-between">
                        <span class="text-muted">Nomor Kamar</span>
                        <span class="fw-bold">{{ $kamar->nomor_kamar }}</span>
                    </li>
                    <li class="list-group-item bg-transparent px-0 d-flex justify-content-between">
                        <span class="text-muted">Tarif Sewa</span>
                        <span class="fw-bold">Rp{{ number_format($kamar->tarif, 0, ',', '.') }} / bulan</span>
                    </li>
                    <li class="list-group-item bg-transparent px-0 d-flex justify-content-between">
                        <span class="text-muted">Status Kamar</span>
                        <span class="fw-bold text-capitalize">{{ $kamar->status }}</span>
                    </li>
                    <li class="list-group-item bg-transparent px-0 d-flex justify-content-between">
                        <span class="text-muted">Jumlah Foto</span>
                        <span class="fw-bold">{{ $kamar->fotos_count }} foto</span>
                    </li>
                    <li class="list-group-item bg-transparent px-0 d-flex justify-content-between">
                        <span class="text-muted">Penanda Unggulan</span>
                        <span class="fw-bold">{{ $kamar->unggulan ? 'Ya (Unggulan)' : 'Tidak' }}</span>
                    </li>
                </ul>
            </div>

            {{-- Tombol Ya mengirim POST hapus, sedangkan Batal kembali ke form ubah. --}}
            <form action="{{ route('pengelola.kamar.destroy', $kamar->id) }}" method="POST">
                @csrf
                <div class="d-flex flex-column flex-sm-row gap-3">
                    <button type="submit" class="btn btn-danger btn-lg rounded-pill px-4 py-3 fw-bold fs-4 flex-fill">
                        Ya, Hapus Kamar
                    </button>
                    <a href="{{ route('pengelola.kamar.edit', $kamar->id) }}" class="btn btn-secondary btn-lg rounded-pill px-4 py-3 fw-bold fs-4 d-inline-flex align-items-center justify-content-center">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection