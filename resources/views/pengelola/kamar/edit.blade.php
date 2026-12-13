{{--
  NAMA FILE: resources/views/pengelola/kamar/edit.blade.php
  FUNGSI: Menampilkan formulir ubah data kamar beserta pengelolaan foto dan status booking di panel pengelola.
  HALAMAN: Panel Pengelola - Ubah Kamar.
  CARA MENGUBAH: Sesuaikan isian form ubah kamar atau galeri foto di sini.
--}}

@extends('layouts.panel.main')

{{-- 
  NAMA FILE: edit.blade.php (Modul Kamar - DITAMBAHKAN TAHAP 5A, TAHAP 8, TAHAP 9A, REVISI KAMAR 1 & FOTO TUNGGAL)
  FUNGSI: Form ubah kamar dengan penempatan denah, fasilitas, ukuran, status booking, konfirmasi tarif, foto standar kamar, dan zona berbahaya.
  CARA MENGUBAH: Sesuaikan batas tarif di config/kos.php serta opsi denah/fasilitas/booking di config/denah.php.
--}}

@section('title', 'Ubah Kamar - Kos Azelia')

@section('content')
@php
    // Pemeriksaan ini menentukan apakah tombol hapus boleh aktif atau harus dinonaktifkan.
    $punyaPenghuni = $kamar->penghuni()->exists();
    $sedangTerisi = $kamar->status === 'terisi' || $kamar->penghuniAktif !== null;
    $tidakBisaDihapus = $punyaPenghuni || $sedangTerisi;
    $alasanNonaktif = $punyaPenghuni
        ? "Kamar {$kamar->nomor_kamar} tidak bisa dihapus karena pernah atau sedang dihuni (riwayat pembayaran harus tetap tersimpan)."
        : ($sedangTerisi
            ? "Kamar {$kamar->nomor_kamar} tidak bisa dihapus karena statusnya sedang terisi."
            : null);

    // Persentase perubahan menentukan apakah konfirmasi tarif ekstra perlu ditampilkan.
    $tarifLama = (int) $kamar->tarif;
    $tarifInputSekarang = (int) old('tarif', $tarifLama);
    $persenBedaSekarang = ($tarifLama > 0) ? (abs($tarifInputSekarang - $tarifLama) / $tarifLama) * 100 : 0;
    $perluCentangTarif = ($persenBedaSekarang > ($tarifUbahPersen ?? 30)) || session()->has('perlu_konfirmasi_tarif') || $errors->has('yakin_tarif_berubah');
    $teksPeringatanTarif = session('perlu_konfirmasi_tarif')
        ?? $errors->first('yakin_tarif_berubah')
        ?? ('Tarif berubah dari Rp' . number_format($tarifLama, 0, ',', '.') . ' menjadi Rp' . number_format($tarifInputSekarang, 0, ',', '.') . '. Periksa kembali.');

    // Nilai lama dipersiapkan agar form tetap menampilkan pilihan yang sudah tersimpan.
    $lantaiOld = old('lantai_denah', $kamar->lantai_denah !== null ? (string) $kamar->lantai_denah : '');
    $slotOld = old('denah_slot', $kamar->denah_slot ?? '');

    $fasilitasTersimpan = is_array($kamar->fasilitas) ? $kamar->fasilitas : [];
    $pilihanStandarLower = array_map('mb_strtolower', $fasilitasPilihan ?? []);
    $fasilitasTambahanAwal = [];
    foreach ($fasilitasTersimpan as $fItem) {
        if (!in_array(mb_strtolower($fItem), $pilihanStandarLower, true)) {
            $fasilitasTambahanAwal[] = $fItem;
        }
    }
    $fasilitasCheckedOld = old('fasilitas_pilihan', $fasilitasTersimpan);
    $fasilitasLainOld = old('fasilitas_lain', implode(', ', $fasilitasTambahanAwal));

    $bookingAktifOld = $sedangTerisi ? false : (bool) old('booking_aktif', $kamar->booking_aktif);
    $tanggalBookingDefault = old(
        'booking_sampai',
        $kamar->booking_sampai
            ? $kamar->booking_sampai->format('Y-m-d')
            : \Carbon\Carbon::today()->addDays($bookingBawaanHari ?? 7)->toDateString()
    );
    $tanggalMinBooking = \Carbon\Carbon::today()->toDateString();
    $tanggalMaksBooking = \Carbon\Carbon::today()->addDays($bookingMaksHari ?? 60)->toDateString();
@endphp

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h2 class="fw-bold mb-4">Ubah Data Kamar {{ $kamar->nomor_kamar }}</h2>

            <form action="{{ route('pengelola.kamar.update', $kamar->id) }}" method="POST">
                @csrf
                
                {{-- Identitas dan tarif digunakan untuk memvalidasi perubahan besar. --}}
                <div class="mb-4">
                    <label class="form-label fs-5 fw-semibold">Nomor Kamar</label>
                    <input type="text" name="nomor_kamar" class="form-control form-control-lg fs-5 rounded-pill px-4 @error('nomor_kamar') is-invalid @enderror" value="{{ old('nomor_kamar', $kamar->nomor_kamar) }}" required>
                    @error('nomor_kamar')<div class="invalid-feedback fs-6">{{ $message }}</div>@enderror
                </div>

                {{-- Pratinjau rupiah membantu pengelola membaca nominal sebelum disimpan. --}}
                <div class="mb-4">
                    <label class="form-label fs-5 fw-semibold">Tarif Sewa Per Bulan (Rp)</label>
                    <input
                        type="number"
                        name="tarif"
                        id="inputTarifEdit"
                        data-tarif-lama="{{ $tarifLama }}"
                        data-batas-persen="{{ $tarifUbahPersen ?? 30 }}"
                        class="form-control form-control-lg fs-5 rounded-pill px-4 @error('tarif') is-invalid @enderror"
                        value="{{ old('tarif', $kamar->tarif) }}"
                        min="{{ $tarifMin ?? 100000 }}"
                        max="{{ $tarifMaks ?? 5000000 }}"
                        step="1"
                        required
                    >
                    <small class="text-muted d-block mt-2 fs-6">
                        Pratinjau Tarif: <strong id="previewRupiahEdit" class="text-primary">Rp0</strong>
                        (Rentang: Rp{{ number_format($tarifMin ?? 100000, 0, ',', '.') }} - Rp{{ number_format($tarifMaks ?? 5000000, 0, ',', '.') }})
                    </small>
                    @error('tarif')<div class="invalid-feedback fs-6">{{ $message }}</div>@enderror

                    {{-- Kotak ini muncul bila perubahan tarif melewati batas persentase. --}}
                    <div id="kotakKonfirmasiTarif" class="alert alert-warning rounded-4 p-3 mt-3 {{ $perluCentangTarif ? '' : 'd-none' }}">
                        <div class="fw-bold fs-6 text-dark mb-2" id="teksPeringatanTarif">{{ $teksPeringatanTarif }}</div>
                        <div class="form-check">
                            <input
                                type="checkbox"
                                name="yakin_tarif_berubah"
                                value="1"
                                id="yakinTarifBerubah"
                                class="form-check-input @error('yakin_tarif_berubah') is-invalid @enderror"
                                {{ old('yakin_tarif_berubah') ? 'checked' : '' }}
                            >
                            <label class="form-check-label fw-semibold fs-6 text-dark" for="yakinTarifBerubah">
                                Saya yakin tarif ini benar
                            </label>
                            @error('yakin_tarif_berubah')<div class="invalid-feedback d-block fs-6">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                {{-- Ukuran kamar bersifat opsional dan dibatasi 30 karakter. --}}
                <div class="mb-4">
                    <label class="form-label fs-5 fw-semibold">Ukuran Kamar (Opsional)</label>
                    <input type="text" name="ukuran" class="form-control form-control-lg fs-5 rounded-pill px-4 @error('ukuran') is-invalid @enderror" value="{{ old('ukuran', $kamar->ukuran) }}" maxlength="30" placeholder="Contoh: 3 x 4 m">
                    @error('ukuran')<div class="invalid-feedback fs-6">{{ $message }}</div>@enderror
                </div>

                {{-- Pemilihan lantai dan slot harus cocok dengan konfigurasi denah. --}}
                <div class="mb-4 p-4 bg-light rounded-4 border">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center p-2">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                                <path d="M3 9h18M9 21V9"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="h4 fw-bold mb-0">Penempatan di Denah</h3>
                            <small class="text-muted fs-6">Pilih lantai dan posisi kotak kamar di denah interaktif.</small>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fs-5 fw-semibold" for="pilihLantaiDenahEdit">Lantai Denah</label>
                            <select name="lantai_denah" id="pilihLantaiDenahEdit" class="form-select form-select-lg fs-5 rounded-pill px-4 @error('lantai_denah') is-invalid @enderror">
                                <option value="" {{ (string) $lantaiOld === '' ? 'selected' : '' }}>Belum ditempatkan di denah</option>
                                <option value="1" {{ (string) $lantaiOld === '1' ? 'selected' : '' }}>Lantai 1 ({{ count($slotTersediaPerLantai[1] ?? []) }} slot tersedia)</option>
                                <option value="2" {{ (string) $lantaiOld === '2' ? 'selected' : '' }}>Lantai 2 ({{ count($slotTersediaPerLantai[2] ?? []) }} slot tersedia)</option>
                            </select>
                            @error('lantai_denah')<div class="invalid-feedback d-block fs-6">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fs-5 fw-semibold" for="pilihSlotDenahEdit">Posisi di Denah</label>
                            <select
                                name="denah_slot"
                                id="pilihSlotDenahEdit"
                                data-slot-terpilih="{{ $slotOld }}"
                                class="form-select form-select-lg fs-5 rounded-pill px-4 @error('denah_slot') is-invalid @enderror"
                                {{ (string) $lantaiOld === '' ? 'disabled' : '' }}
                            >
                                <option value="">-- Pilih posisi kamar --</option>
                            </select>
                            @error('denah_slot')<div class="invalid-feedback d-block fs-6">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                {{-- Fasilitas standar dipilih lewat checkbox dan fasilitas lain dipisah koma. --}}
                <div class="mb-4 p-4 bg-light rounded-4 border">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center p-2">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M9 11l3 3L22 4"></path>
                                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="h4 fw-bold mb-0">Fasilitas Kamar</h3>
                            <small class="text-muted fs-6">Maksimal 12 fasilitas. Jika dikosongkan, akan memakai fasilitas bawaan lantai.</small>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        @foreach($fasilitasPilihan as $idx => $namaFasilitas)
                            <div class="col-md-6">
                                <div class="form-check p-3 bg-white rounded-3 border">
                                    <input
                                        class="form-check-input ms-0 me-2"
                                        type="checkbox"
                                        name="fasilitas_pilihan[]"
                                        value="{{ $namaFasilitas }}"
                                        id="fasilitasEditCheck{{ $idx }}"
                                        {{ in_array($namaFasilitas, $fasilitasCheckedOld, true) ? 'checked' : '' }}
                                    >
                                    <label class="form-check-label fs-5 fw-semibold" for="fasilitasEditCheck{{ $idx }}">
                                        {{ $namaFasilitas }}
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <label class="form-label fs-5 fw-semibold" for="fasilitasLainEdit">Fasilitas Lain (pisahkan dengan koma)</label>
                        <input
                            type="text"
                            name="fasilitas_lain"
                            id="fasilitasLainEdit"
                            class="form-control form-control-lg fs-5 rounded-pill px-4 @error('fasilitas_lain') is-invalid @enderror"
                            value="{{ $fasilitasLainOld }}"
                            placeholder="Contoh: Cermin dinding, Rak sepatu, Gantungan baju"
                        >
                        @error('fasilitas_lain')<div class="invalid-feedback d-block fs-6">{{ $message }}</div>@enderror
                    </div>
                </div>

                {{-- Booking dinonaktifkan saat kamar sedang dihuni penghuni aktif. --}}
                <div class="mb-4 p-4 bg-light rounded-4 border">
                    <div class="fs-5 fw-semibold">
                        Status Kamar Saat Ini:
                        @if($sedangTerisi)
                            <span class="badge bg-danger fs-6">Terisi</span>
                        @elseif($kamar->status_tampil === 'booking')
                            <span class="badge bg-warning text-dark fs-6">Booking</span>
                        @else
                            <span class="badge bg-success fs-6">Kosong</span>
                        @endif
                    </div>
                    <small class="text-muted d-block mt-1 mb-3 fs-6">Status terisi atau kosong berubah otomatis saat penghuni masuk atau keluar.</small>

                    @if($kamar->booking_kedaluwarsa && !$sedangTerisi)
                        <div class="alert alert-warning rounded-4 p-3 mb-3 fs-6">
                            Catatan: Status booking sebelumnya sudah melewati tanggal batas ({{ $kamar->booking_sampai->format('d-m-Y') }}). Perbarui tanggal atau matikan saklar booking bila dibatalkan.
                        </div>
                    @endif

                    <hr class="my-3">

                    <div class="form-check form-switch mb-3">
                        <input
                            type="checkbox"
                            name="booking_aktif"
                            value="1"
                            class="form-check-input ms-0 me-3"
                            id="switchBookingAktifEdit"
                            {{ $bookingAktifOld ? 'checked' : '' }}
                            {{ $sedangTerisi ? 'disabled' : '' }}
                        >
                        <label class="form-check-label fs-5 fw-bold" for="switchBookingAktifEdit">
                            Kamar sedang dibooking
                            <span class="d-block text-muted fw-normal fs-6">
                                @if($sedangTerisi)
                                    Dinonaktifkan karena kamar ini sedang ditempati penghuni aktif.
                                @else
                                    Tandai kamar ini sedang dipesan calon penghuni sebelum masuk.
                                @endif
                            </span>
                        </label>
                    </div>
                    @error('booking_aktif')<div class="invalid-feedback d-block fs-6 mb-2">{{ $message }}</div>@enderror

                    <div id="areaDetailBookingEdit" class="{{ ($bookingAktifOld && !$sedangTerisi) ? '' : 'd-none' }}">
                        <div class="mb-3">
                            <label class="form-label fs-5 fw-semibold" for="inputBookingSampaiEdit">Sampai tanggal</label>
                            <input
                                type="date"
                                name="booking_sampai"
                                id="inputBookingSampaiEdit"
                                class="form-control form-control-lg fs-5 rounded-pill px-4 @error('booking_sampai') is-invalid @enderror"
                                value="{{ $tanggalBookingDefault }}"
                                min="{{ $tanggalMinBooking }}"
                                max="{{ $tanggalMaksBooking }}"
                                {{ $sedangTerisi ? 'disabled' : '' }}
                            >
                            <small class="text-muted d-block mt-1 fs-6">Bawaan {{ $bookingBawaanHari ?? 7 }} hari dari hari ini (maksimal {{ $bookingMaksHari ?? 60 }} hari).</small>
                            @error('booking_sampai')<div class="invalid-feedback d-block fs-6">{{ $message }}</div>@enderror
                        </div>

                        <div>
                            <label class="form-label fs-5 fw-semibold" for="inputBookingCatatanEdit">Catatan booking (internal)</label>
                            <input
                                type="text"
                                name="booking_catatan"
                                id="inputBookingCatatanEdit"
                                class="form-control form-control-lg fs-5 rounded-pill px-4 @error('booking_catatan') is-invalid @enderror"
                                value="{{ old('booking_catatan', $kamar->booking_catatan) }}"
                                maxlength="150"
                                placeholder="Contoh: menunggu DP"
                                {{ $sedangTerisi ? 'disabled' : '' }}
                            >
                            <small class="text-muted d-block mt-1 fs-6">Jangan menulis nama atau nomor HP; cukup catatan singkat seperti: menunggu DP.</small>
                            @error('booking_catatan')<div class="invalid-feedback d-block fs-6">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                {{-- Deskripsi, penanda unggulan, dan foto standar dikelola pada bagian ini. --}}
                {{-- DITAMBAHKAN TAHAP 5A: Deskripsi Singkat Kamar --}}
                <div class="mb-4">
                    <label class="form-label fs-5 fw-semibold">Deskripsi Singkat Kamar (Opsional, Maks 300 karakter)</label>
                    <textarea name="deskripsi" class="form-control fs-5 rounded-4 p-3 @error('deskripsi') is-invalid @enderror" rows="3" maxlength="300">{{ old('deskripsi', $kamar->deskripsi) }}</textarea>
                    @error('deskripsi')<div class="invalid-feedback fs-6">{{ $message }}</div>@enderror
                </div>

                {{-- DITAMBAHKAN TAHAP 5A: Saklar Kamar Unggulan --}}
                <div class="mb-4 form-check form-switch p-3 bg-light rounded-4">
                    <input type="checkbox" name="unggulan" value="1" class="form-check-input ms-0 me-3" id="unggulanSwitch" {{ old('unggulan', $kamar->unggulan) ? 'checked' : '' }}>
                    <label class="form-check-label fs-5 fw-semibold pt-1" for="unggulanSwitch">
                        ⭐ Jadikan Kamar Unggulan <span class="d-block text-muted fs-6">Tampil di bagian paling atas halaman calon penghuni.</span>
                    </label>
                </div>

                {{-- Foto Standar Bersama untuk Semua Kamar --}}
                <div class="mb-4 p-4 bg-light rounded-4 border">
                    <label class="form-label fs-5 fw-semibold d-block mb-2">Foto Kamar (Standar Bersama)</label>
                    <p class="text-muted fs-6 mb-3">Seluruh kamar menggunakan 1 foto ruangan standar yang sama.</p>
                    <img src="{{ $kamar->sampul_url }}" alt="Foto Kamar {{ $kamar->nomor_kamar }}" class="rounded-4 border object-fit-cover" style="max-height: 220px; width: 100%; max-width: 360px;">
                </div>

                <div class="d-flex gap-3">
                    <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5 py-3 fw-bold fs-4 flex-fill">Ya, Simpan Perubahan</button>
                    <a href="{{ route('pengelola.kamar') }}" class="btn btn-secondary btn-lg rounded-pill px-5 py-3 fw-bold fs-4">Batal</a>
                </div>
            </form>

            {{-- ===== BAGIAN: ZONA BERBAHAYA HAPUS KAMAR (TAHAP 8) ===== --}}
            <hr class="my-5">
            <div class="border border-danger rounded-4 p-4 bg-light">
                <h3 class="h4 fw-bold text-danger mb-2">Zona Berbahaya</h3>
                <p class="text-muted fs-5 mb-4">
                    Menghapus kamar akan menghapus data kamar secara permanen.
                </p>

                @if($tidakBisaDihapus)
                    <button type="button" class="btn btn-outline-danger btn-lg rounded-pill px-4 py-3 fw-bold fs-5 disabled" aria-disabled="true" disabled>
                        Hapus Kamar Ini
                    </button>
                    <div class="text-danger fw-semibold fs-6 mt-3">
                        {{ $alasanNonaktif }}
                    </div>
                @else
                    <a href="{{ route('pengelola.kamar.hapus', $kamar->id) }}" class="btn btn-outline-danger btn-lg rounded-pill px-4 py-3 fw-bold fs-5 d-inline-flex align-items-center justify-content-center">
                        Hapus Kamar Ini
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const inputTarif = document.getElementById('inputTarifEdit');
        const previewRupiah = document.getElementById('previewRupiahEdit');
        const kotakKonfirmasi = document.getElementById('kotakKonfirmasiTarif');
        const teksPeringatan = document.getElementById('teksPeringatanTarif');

        function formatRupiah(nilai) {
            const angka = parseInt(nilai, 10);
            if (isNaN(angka)) return 'Rp0';
            return 'Rp' + angka.toLocaleString('id-ID');
        }

        function evaluasiTarif() {
            if (!inputTarif) return;
            const nilaiBaru = parseInt(inputTarif.value, 10);
            const tarifLama = parseInt(inputTarif.getAttribute('data-tarif-lama'), 10);
            const batasPersen = parseFloat(inputTarif.getAttribute('data-batas-persen'));

            if (previewRupiah) {
                previewRupiah.textContent = formatRupiah(inputTarif.value);
            }

            if (kotakKonfirmasi && !isNaN(nilaiBaru) && tarifLama > 0 && nilaiBaru !== tarifLama) {
                const selisihPersen = (Math.abs(nilaiBaru - tarifLama) / tarifLama) * 100;
                if (selisihPersen > batasPersen) {
                    kotakKonfirmasi.classList.remove('d-none');
                    if (teksPeringatan) {
                        teksPeringatan.textContent = 'Tarif berubah dari ' + formatRupiah(tarifLama) + ' menjadi ' + formatRupiah(nilaiBaru) + '. Periksa kembali.';
                    }
                }
            }
        }

        if (inputTarif) {
            evaluasiTarif();
            inputTarif.addEventListener('input', evaluasiTarif);
        }

        // DITAMBAHKAN REVISI KAMAR 1: Perbarui daftar posisi slot saat lantai denah diganti
        const slotPerLantai = @json($slotTersediaPerLantai ?? [1 => [], 2 => []]);
        const selectLantai = document.getElementById('pilihLantaiDenahEdit');
        const selectSlot = document.getElementById('pilihSlotDenahEdit');

        function perbaruiOpsiSlotEdit(pertahankanSlotAwal) {
            if (!selectLantai || !selectSlot) return;
            const lantai = selectLantai.value;
            const slotAwal = pertahankanSlotAwal ? selectSlot.getAttribute('data-slot-terpilih') : '';

            selectSlot.innerHTML = '';
            const opsiDefault = document.createElement('option');
            opsiDefault.value = '';

            if (!lantai || !slotPerLantai[lantai]) {
                opsiDefault.textContent = '-- Pilih lantai terlebih dahulu --';
                selectSlot.appendChild(opsiDefault);
                selectSlot.disabled = true;
                return;
            }

            const daftarSlot = slotPerLantai[lantai];
            opsiDefault.textContent = daftarSlot.length > 0
                ? '-- Pilih posisi kamar --'
                : 'Semua slot di lantai ini sudah terisi';
            selectSlot.appendChild(opsiDefault);

            daftarSlot.forEach(function (kodeSlot) {
                const opt = document.createElement('option');
                opt.value = kodeSlot;
                opt.textContent = kodeSlot;
                if (slotAwal && slotAwal === kodeSlot) {
                    opt.selected = true;
                }
                selectSlot.appendChild(opt);
            });

            selectSlot.disabled = daftarSlot.length === 0;
        }

        if (selectLantai && selectSlot) {
            perbaruiOpsiSlotEdit(true);
            selectLantai.addEventListener('change', function () {
                perbaruiOpsiSlotEdit(false);
            });
        }

        // DITAMBAHKAN REVISI KAMAR 1: Tampilkan/sembunyikan detail booking saat saklar diubah
        const switchBooking = document.getElementById('switchBookingAktifEdit');
        const areaBooking = document.getElementById('areaDetailBookingEdit');
        if (switchBooking && areaBooking) {
            switchBooking.addEventListener('change', function () {
                areaBooking.classList.toggle('d-none', !this.checked);
            });
        }
    });
</script>
@endsection