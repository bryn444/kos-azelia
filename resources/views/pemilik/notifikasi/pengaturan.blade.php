{{--
  NAMA FILE: resources/views/pemilik/notifikasi/pengaturan.blade.php
  FUNGSI: Menampilkan halaman pengaturan preferensi jenis notifikasi untuk pemilik kos.
  HALAMAN: Panel Pemilik - Pengaturan Notifikasi.
  CARA MENGUBAH: Sesuaikan daftar sakelar (toggle) jenis notifikasi di sini.
--}}

@extends('layouts.panel.main')

@section('title', 'Pengaturan Notifikasi - Kos Azelia')

@section('content')
{{-- ===== BAGIAN: HEADER PENGATURAN NOTIFIKASI ===== --}}
{{-- Header memberi tautan kembali ke daftar notifikasi. --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Pengaturan Notifikasi</h2>
        <p class="text-muted fs-5 mb-0">
            Pilih jenis pemberitahuan yang ingin ditampilkan untuk akun pemilik.
        </p>
    </div>
    <a href="{{ route('pemilik.notifikasi') }}" class="btn btn-outline-secondary btn-lg rounded-pill px-4 fw-bold notif-btn-60">
        Kembali ke Notifikasi
    </a>
</div>

{{-- Error validasi ditampilkan semua agar pengguna tahu jenis yang tidak diterima. --}}
@if($errors->any())
    <div class="alert alert-danger fs-5 rounded-4 mb-4">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Saklar terkunci selalu dikirim aktif, sedangkan saklar lain mengikuti pilihan. --}}
<form action="{{ route('pemilik.notifikasi.pengaturan.simpan') }}" method="POST">
    @csrf

    <div class="d-flex flex-column gap-3 mb-4">
        @foreach($daftarJenis as $kode => $info)
            {{-- Jenis terkunci tidak dapat dinonaktifkan oleh pemilik. --}}
            @php
                $terkunci = !empty($info['terkunci']);
                $aktif = $terkunci ? true : (bool) ($statusAktif[$kode] ?? true);
            @endphp

            <div class="card shadow-sm rounded-4 p-4 notif-kartu-item">
                <div class="d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <label for="saklar_{{ $kode }}" class="form-check-label fw-bold fs-4 d-block mb-1">
                            {{ $info['label'] }}
                        </label>
                        <p class="text-muted fs-5 mb-0">{{ $info['keterangan'] }}</p>
                        @if($terkunci)
                            <span class="badge bg-warning text-dark fs-6 mt-2">
                                Wajib aktif untuk pengawasan
                            </span>
                        @endif
                    </div>

                    <div class="form-check form-switch m-0">
                        @if($terkunci)
                            <input type="hidden" name="jenis[]" value="{{ $kode }}">
                            <input class="form-check-input notif-saklar-besar"
                                   type="checkbox"
                                   role="switch"
                                   id="saklar_{{ $kode }}"
                                   checked
                                   disabled>
                        @else
                            <input class="form-check-input notif-saklar-besar"
                                   type="checkbox"
                                   role="switch"
                                   id="saklar_{{ $kode }}"
                                   name="jenis[]"
                                   value="{{ $kode }}"
                                   {{ $aktif ? 'checked' : '' }}>
                        @endif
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