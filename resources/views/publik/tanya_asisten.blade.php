{{--
  NAMA FILE: resources/views/publik/tanya_asisten.blade.php
  FUNGSI: Antarmuka chat interaktif dengan asisten virtual berbasis database, API asisten, atau pencocokan cadangan.
  HALAMAN: Tanya Asisten (/tanya-asisten).
  CARA MENGUBAH: Sesuaikan teks pertanyaan cepat atau tata letak kotak chat pada bagian di bawah ini.
--}}
@extends('layouts.publik')

@section('title', 'Tanya Asisten Virtual - Kos Azelia')

@section('content')
@php
    // Data session dipakai sebagai fallback bila halaman dikirim tanpa JavaScript.
    $jawabanSession = session('jawaban_hasil');
    $sumberSession = is_array(session('jawaban_sumber')) ? session('jawaban_sumber') : [];
    $waUrlSession = session('jawaban_wa_url');
@endphp

{{-- ===== BAGIAN: HALAMAN TANYA ASISTEN ===== --}}
<div class="container my-5 py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="text-center mb-4">
                <h1 class="fw-bold mb-2">Tanya Asisten Kos Azelia</h1>
                <p class="text-muted">Punya pertanyaan seputar kamar, harga, atau fasilitas? Ketik pertanyaan Anda di bawah ini.</p>
            </div>

            {{-- Tombol cepat mengisi pertanyaan umum tanpa pengguna mengetik ulang. --}}
            <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
                <button type="button" class="btn btn-outline-dark rounded-pill px-4 py-2 small btn-pertanyaan-cepat" data-query="Berapa harga sewa per bulan?">Berapa harga per bulan?</button>
                <button type="button" class="btn btn-outline-dark rounded-pill px-4 py-2 small btn-pertanyaan-cepat" data-query="Apa saja fasilitas yang disediakan?">Fasilitas kos</button>
                <button type="button" class="btn btn-outline-dark rounded-pill px-4 py-2 small btn-pertanyaan-cepat" data-query="Apakah boleh membawa hewan peliharaan?">Hewan peliharaan</button>
                <button type="button" class="btn btn-outline-dark rounded-pill px-4 py-2 small btn-pertanyaan-cepat" data-query="Apakah masih ada kamar kosong?">Kamar kosong</button>
            </div>

            {{-- Indikator dan kotak jawaban memberi umpan balik saat proses berlangsung. --}}
            <div class="card border-0 shadow-sm rounded-4 p-3 mb-3 bg-light d-none" id="indikatorMengetikAsisten" aria-live="polite">
                <p class="mb-0 text-muted fw-semibold" id="teksMengetikAsisten">Asisten sedang mengetik...</p>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-light border-start border-primary border-5 {{ $jawabanSession ? '' : 'd-none' }}" id="kotakJawabanAsisten" aria-live="polite">
                <h2 class="h4 fw-bold text-primary mb-2">Jawaban Asisten:</h2>
                <p class="fs-5 mb-2 text-dark" id="teksJawabanAsisten">{{ $jawabanSession ?? '' }}</p>
                <p class="small text-muted mb-2 {{ !empty($sumberSession) ? '' : 'd-none' }}" id="sumberJawabanAsisten">
                    @if(!empty($sumberSession))
                        Sumber: {{ implode(', ', $sumberSession) }}
                    @endif
                </p>
                <div class="{{ $waUrlSession ? '' : 'd-none' }}" id="wadahWaJawabanAsisten">
                    <a
                        href="{{ $waUrlSession ?? '#' }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-sm btn-outline-primary rounded-pill px-3 py-2 fw-semibold"
                        id="tautanWaJawabanAsisten"
                    >Tanya lewat WhatsApp</a>
                </div>
            </div>

            {{-- Form mengirim pertanyaan ke server dan tetap bekerja bila JavaScript tidak aktif. --}}
            <div class="bg-white border rounded-4 shadow-sm p-4 p-md-5">
                @if ($errors->any())
                    <div class="alert alert-warning rounded-4 mb-4" role="alert">
                        {{ $errors->first('pertanyaan') ?: 'Pertanyaan tidak boleh kosong atau lebih dari 200 karakter.' }}
                    </div>
                @endif

                {{-- Maksimal 200 karakter sesuai aturan validasi controller. --}}
                <form action="{{ route('publik.tanya.process') }}" method="POST" id="formTanyaAsisten">
                    @csrf
                    <div class="mb-4">
                        <label for="inputPertanyaan" class="form-label fw-bold mb-2">Tulis Pertanyaan Anda (Maks 200 karakter):</label>
                        <textarea name="pertanyaan" id="inputPertanyaan" rows="4" class="form-control rounded-4 p-3" maxlength="200" placeholder="Contoh: Apakah listrik sudah termasuk?" required>{{ old('pertanyaan') }}</textarea>
                    </div>
                    <div class="d-grid">
                        <button type="submit" id="btnKirimPertanyaan" class="btn-pil-biru py-3">Kirim Pertanyaan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/publik.js') }}"></script>
@endsection