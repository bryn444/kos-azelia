{{--
  NAMA FILE: resources/views/pengelola/lainnya/edit.blade.php
  FUNGSI: Menampilkan formulir ubah informasi atau aturan kos di panel pengelola.
  HALAMAN: Panel Pengelola - Ubah Informasi Kos.
  CARA MENGUBAH: Sesuaikan isian form ubah informasi kos di sini.
--}}

@extends('layouts.panel.main')

@section('title', 'Ubah Informasi Kos - Kos Azelia')

@section('content')
{{-- Form mengisi nilai lama dan mengirim perubahan ke controller yang memvalidasi. --}}
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h2 class="fw-bold mb-4">Ubah Informasi Kos</h2>

            {{-- Nilai old dipakai bila validasi gagal agar perubahan belum tersimpan tidak hilang. --}}
            <form action="{{ route('pengelola.lainnya.update', $informasiKos->id) }}" method="POST">
                @csrf
                <div class="mb-4">
                    <label class="form-label fs-5 fw-semibold">Kategori</label>
                    <input type="text" name="kategori" class="form-control form-control-lg fs-5 rounded-pill px-4" value="{{ old('kategori', $informasiKos->kategori) }}" required>
                </div>

                <div class="mb-4">
                    <label class="form-label fs-5 fw-semibold">Judul Informasi</label>
                    <input type="text" name="judul" class="form-control form-control-lg fs-5 rounded-pill px-4" value="{{ old('judul', $informasiKos->judul) }}" required>
                </div>

                <div class="mb-4">
                    <label class="form-label fs-5 fw-semibold">Deskripsi / Isi</label>
                    <textarea name="deskripsi" class="form-control fs-5 rounded-4 p-3" rows="3" required>{{ old('deskripsi', $informasiKos->deskripsi) }}</textarea>
                </div>

                <div class="d-flex gap-3">
                    <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5 py-3 fw-bold fs-4 flex-fill">Ya, Simpan</button>
                    <a href="{{ route('pengelola.lainnya') }}" class="btn btn-secondary btn-lg rounded-pill px-5 py-3 fw-bold fs-4">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection