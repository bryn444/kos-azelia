{{--
  NAMA FILE: resources/views/pengelola/notifikasi/pengaturan.blade.php
  FUNGSI: Halaman pengaturan saklar besar jenis notifikasi untuk akun pengelola.
  HALAMAN: Panel Pengelola - Pengaturan Notifikasi (/pengelola/notifikasi/pengaturan).
  CARA MENGUBAH: Sesuaikan teks keterangan atau ukuran saklar pada bagian di bawah ini.
--}}
@extends('layouts.panel.main')

@section('title', 'Pengaturan Notifikasi Pengelola - Kos Azelia')

@section('content')
{{-- ===== BAGIAN: HEADER PENGATURAN NOTIFIKASI PENGELOLA ===== --}}
{{-- Header memuat tautan kembali ke daftar notifikasi pengelola. --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Pengaturan Notifikasi</h2>
        <p class="text-muted fs-5 mb-0">
            Pilih jenis pengingat yang ingin ditampilkan untuk akun pengelola.
        </p>
    </div>
    <a href="{{ route('pengelola.notifikasi') }}" class="btn btn-outline-secondary btn-lg rounded-pill px-4 fw-bold notif-btn-60">
        Kembali ke Notifikasi
    </a>
</div>

{{-- Semua error validasi ditampilkan agar jenis notifikasi yang salah mudah diperbaiki. --}}
@if($errors->any())
    <div class="alert alert-danger fs-5 rounded-4 mb-4">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Saklar mengirim kode jenis notifikasi yang dipilih ke controller. --}}
<form action="{{ route('pengelola.notifikasi.pengaturan.simpan') }}" method="POST">
    @csrf

    <div class="d-flex flex-column gap-3 mb-4">
        @foreach($daftarJenis as $kode => $info)
            {{-- Status aktif berasal dari preferensi akun yang sedang login. --}}
            @php
                $aktif = (bool) ($statusAktif[$kode] ?? true);
            @endphp

            <div class="card shadow-sm rounded-4 p-4 notif-kartu-item">
                <div class="d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <label for="saklar_pengelola_{{ $kode }}" class="form-check-label fw-bold fs-4 d-block mb-1">
                            {{ $info['label'] }}
                        </label>
                        <p class="text-muted fs-5 mb-0">{{ $info['keterangan'] }}</p>
                    </div>

                    <div class="form-check form-switch m-0">
                        <input class="form-check-input notif-saklar-besar"
                               type="checkbox"
                               role="switch"
                               id="saklar_pengelola_{{ $kode }}"
                               name="jenis[]"
                               value="{{ $kode }}"
                               {{ $aktif ? 'checked' : '' }}>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold w-100 notif-btn-60">
        Simpan Pengaturan
    </button>
</form>
@endsection