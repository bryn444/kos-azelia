@extends('layouts.panel.main')

{{-- 
  NAMA FILE: create.blade.php (Modul Kamar - DITAMBAHKAN TAHAP 5A, TAHAP 9A & REVISI KAMAR 1)
  FUNGSI: Form tambah kamar baru dengan penempatan denah, fasilitas, ukuran, status booking, pratinjau tarif, dan unggah foto.
  CARA MENGUBAH: Sesuaikan batas tarif di config/kos.php serta opsi denah/fasilitas/booking di config/denah.php.
--}}

@section('title', 'Tambah Kamar Baru - Kos Azelia')

@section('content')
@php
    // DITAMBAHKAN REVISI KAMAR 1: Siapkan nilai lama untuk pilihan denah, fasilitas, dan tanggal booking default
    $lantaiOld = old('lantai_denah', '');
    $slotOld = old('denah_slot', '');
    $fasilitasOld = old('fasilitas_pilihan', []);
    $bookingAktifOld = (bool) old('booking_aktif', false);
    $tanggalBookingDefault = old('booking_sampai', \Carbon\Carbon::today()->addDays($bookingBawaanHari ?? 7)->toDateString());
    $tanggalMinBooking = \Carbon\Carbon::today()->toDateString();
    $tanggalMaksBooking = \Carbon\Carbon::today()->addDays($bookingMaksHari ?? 60)->toDateString();
@endphp

{{-- ===== BAGIAN: FORM TAMBAH KAMAR BARU ===== --}}
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h2 class="fw-bold mb-4">Tambah Kamar Baru</h2>

            <form action="{{ route('pengelola.kamar.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                
                {{-- ===== BAGIAN: IDENTITAS & TARIF KAMAR ===== --}}
                <div class="mb-4">
                    <label class="form-label fs-5 fw-semibold">Nomor Kamar</label>
                    <input type="text" name="nomor_kamar" class="form-control form-control-lg fs-5 rounded-pill px-4 @error('nomor_kamar') is-invalid @enderror" value="{{ old('nomor_kamar') }}" placeholder="Contoh: K16" required>
                    @error('nomor_kamar')<div class="invalid-feedback fs-6">{{ $message }}</div>@enderror
                </div>

                {{-- Tarif Sewa & Pratinjau Rupiah --}}
                <div class="mb-4">
                    <label class="form-label fs-5 fw-semibold">Tarif Sewa Per Bulan (Rp)</label>
                    <input type="number" name="tarif" id="inputTarifCreate" class="form-control form-control-lg fs-5 rounded-pill px-4 @error('tarif') is-invalid @enderror" value="{{ old('tarif', max(550000, $tarifMin ?? 100000)) }}" min="{{ $tarifMin ?? 100000 }}" max="{{ $tarifMaks ?? 5000000 }}" step="1" required>
                    <small class="text-muted d-block mt-2 fs-6">
                        Pratinjau Tarif: <strong id="previewRupiahCreate" class="text-primary">Rp0</strong>
                        (Rentang: Rp{{ number_format($tarifMin ?? 100000, 0, ',', '.') }} - Rp{{ number_format($tarifMaks ?? 5000000, 0, ',', '.') }})
                    </small>
                    @error('tarif')<div class="invalid-feedback fs-6">{{ $message }}</div>@enderror
                </div>

                {{-- Ukuran Kamar (Opsional) --}}
                <div class="mb-4">
                    <label class="form-label fs-5 fw-semibold">Ukuran Kamar (Opsional)</label>
                    <input type="text" name="ukuran" class="form-control form-control-lg fs-5 rounded-pill px-4 @error('ukuran') is-invalid @enderror" value="{{ old('ukuran') }}" maxlength="30" placeholder="Contoh: 3 x 4 m">
                    @error('ukuran')<div class="invalid-feedback fs-6">{{ $message }}</div>@enderror
                </div>

                {{-- ===== BAGIAN: PENEMPATAN DI DENAH (REVISI KAMAR 1) ===== --}}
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
                            <label class="form-label fs-5 fw-semibold" for="pilihLantaiDenah">Lantai Denah</label>
                            <select name="lantai_denah" id="pilihLantaiDenah" class="form-select form-select-lg fs-5 rounded-pill px-4 @error('lantai_denah') is-invalid @enderror">
                                <option value="" {{ $lantaiOld === '' ? 'selected' : '' }}>Belum ditempatkan di denah</option>
                                <option value="1" {{ (string) $lantaiOld === '1' ? 'selected' : '' }}>Lantai 1 ({{ count($slotTersediaPerLantai[1] ?? []) }} slot bebas)</option>
                                <option value="2" {{ (string) $lantaiOld === '2' ? 'selected' : '' }}>Lantai 2 ({{ count($slotTersediaPerLantai[2] ?? []) }} slot bebas)</option>
                            </select>
                            @error('lantai_denah')<div class="invalid-feedback d-block fs-6">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fs-5 fw-semibold" for="pilihSlotDenah">Posisi di Denah</label>
                            <select
                                name="denah_slot"
                                id="pilihSlotDenah"
                                data-slot-terpilih="{{ $slotOld }}"
                                class="form-select form-select-lg fs-5 rounded-pill px-4 @error('denah_slot') is-invalid @enderror"
                                {{ $lantaiOld === '' ? 'disabled' : '' }}
                            >
                                <option value="">-- Pilih posisi kamar --</option>
                            </select>
                            @error('denah_slot')<div class="invalid-feedback d-block fs-6">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                {{-- ===== BAGIAN: FASILITAS KAMAR (REVISI KAMAR 1) ===== --}}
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
                                        id="fasilitasCheck{{ $idx }}"
                                        {{ in_array($namaFasilitas, $fasilitasOld, true) ? 'checked' : '' }}
                                    >
                                    <label class="form-check-label fs-5 fw-semibold" for="fasilitasCheck{{ $idx }}">
                                        {{ $namaFasilitas }}
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <label class="form-label fs-5 fw-semibold" for="fasilitasLain">Fasilitas Lain (pisahkan dengan koma)</label>
                        <input
                            type="text"
                            name="fasilitas_lain"
                            id="fasilitasLain"
                            class="form-control form-control-lg fs-5 rounded-pill px-4 @error('fasilitas_lain') is-invalid @enderror"
                            value="{{ old('fasilitas_lain') }}"
                            placeholder="Contoh: Cermin dinding, Rak sepatu, Gantungan baju"
                        >
                        @error('fasilitas_lain')<div class="invalid-feedback d-block fs-6">{{ $message }}</div>@enderror
                    </div>
                </div>

                {{-- ===== BAGIAN: STATUS KAMAR & BOOKING (TAHAP 9A & REVISI KAMAR 1) ===== --}}
                <div class="mb-4 p-4 bg-light rounded-4 border">
                    <div class="fs-5 fw-semibold">Status Awal: <span class="badge bg-success fs-6">Kosong</span></div>
                    <small class="text-muted d-block mt-1 mb-3 fs-6">Status terisi atau kosong berubah otomatis saat penghuni masuk atau keluar.</small>

                    <hr class="my-3">

                    <div class="form-check form-switch mb-3">
                        <input
                            type="checkbox"
                            name="booking_aktif"
                            value="1"
                            class="form-check-input ms-0 me-3"
                            id="switchBookingAktif"
                            {{ $bookingAktifOld ? 'checked' : '' }}
                        >
                        <label class="form-check-label fs-5 fw-bold" for="switchBookingAktif">
                            Kamar sedang dibooking
                            <span class="d-block text-muted fw-normal fs-6">Tandai kamar ini sedang dipesan calon penghuni sebelum masuk.</span>
                        </label>
                    </div>
                    @error('booking_aktif')<div class="invalid-feedback d-block fs-6 mb-2">{{ $message }}</div>@enderror

                    <div id="areaDetailBooking" class="{{ $bookingAktifOld ? '' : 'd-none' }}">
                        <div class="mb-3">
                            <label class="form-label fs-5 fw-semibold" for="inputBookingSampai">Sampai tanggal</label>
                            <input
                                type="date"
                                name="booking_sampai"
                                id="inputBookingSampai"
                                class="form-control form-control-lg fs-5 rounded-pill px-4 @error('booking_sampai') is-invalid @enderror"
                                value="{{ $tanggalBookingDefault }}"
                                min="{{ $tanggalMinBooking }}"
                                max="{{ $tanggalMaksBooking }}"
                            >
                            <small class="text-muted d-block mt-1 fs-6">Bawaan {{ $bookingBawaanHari ?? 7 }} hari dari hari ini (maksimal {{ $bookingMaksHari ?? 60 }} hari).</small>
                            @error('booking_sampai')<div class="invalid-feedback d-block fs-6">{{ $message }}</div>@enderror
                        </div>

                        <div>
                            <label class="form-label fs-5 fw-semibold" for="inputBookingCatatan">Catatan booking (internal)</label>
                            <input
                                type="text"
                                name="booking_catatan"
                                id="inputBookingCatatan"
                                class="form-control form-control-lg fs-5 rounded-pill px-4 @error('booking_catatan') is-invalid @enderror"
                                value="{{ old('booking_catatan') }}"
                                maxlength="150"
                                placeholder="Contoh: menunggu DP"
                            >
                            <small class="text-muted d-block mt-1 fs-6">Jangan menulis nama atau nomor HP; cukup catatan singkat seperti: menunggu DP.</small>
                            @error('booking_catatan')<div class="invalid-feedback d-block fs-6">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                {{-- ===== BAGIAN: DESKRIPSI, UNGGULAN & FOTO ===== --}}
                {{-- DITAMBAHKAN TAHAP 5A: Deskripsi Singkat Kamar --}}
                <div class="mb-4">
                    <label class="form-label fs-5 fw-semibold">Deskripsi Singkat Kamar (Opsional, Maks 300 karakter)</label>
                    <textarea name="deskripsi" class="form-control fs-5 rounded-4 p-3 @error('deskripsi') is-invalid @enderror" rows="3" maxlength="300" placeholder="Contoh: Kamar luas menghadap taman, kasur queen size, jendela besar...">{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')<div class="invalid-feedback fs-6">{{ $message }}</div>@enderror
                </div>

                {{-- DITAMBAHKAN TAHAP 5A: Saklar Kamar Unggulan --}}
                <div class="mb-4 form-check form-switch p-3 bg-light rounded-4">
                    <input type="checkbox" name="unggulan" value="1" class="form-check-input ms-0 me-3" id="unggulanSwitch" {{ old('unggulan') ? 'checked' : '' }}>
                    <label class="form-check-label fs-5 fw-semibold pt-1" for="unggulanSwitch">
                        ⭐ Jadikan Kamar Unggulan <span class="d-block text-muted fs-6">Tampil di bagian paling atas halaman calon penghuni. (Wajib memiliki minimal 1 foto).</span>
                    </label>
                </div>

                {{-- DITAMBAHKAN TAHAP 5A: Unggah Foto Multiple --}}
                <div class="mb-4">
                    <label class="form-label fs-5 fw-semibold">Unggah Foto Kamar (Maksimal 6 Foto, 2MB per foto)</label>
                    <input type="file" name="fotos[]" id="inputFoto" class="form-control form-control-lg fs-5 rounded-pill px-4 @error('fotos.*') is-invalid @enderror" accept="image/jpeg,image/png,image/jpg,image/webp" multiple>
                    <small class="text-muted d-block mt-2">Foto pertama yang diunggah akan otomatis menjadi foto sampul utama.</small>
                    @error('fotos.*')<div class="invalid-feedback fs-6">{{ $message }}</div>@enderror
                </div>

                {{-- DITAMBAHKAN TAHAP 5A: Pratinjau Foto Sebelum Disimpan (JavaScript) --}}
                <div id="previewContainer" class="row g-3 mb-4 d-none">
                    <div class="col-12"><span class="fw-semibold text-muted">Pratinjau Foto yang Dipilih:</span></div>
                </div>

                <div class="d-flex gap-3">
                    <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5 py-3 fw-bold fs-4 flex-fill">Ya, Simpan</button>
                    <a href="{{ route('pengelola.kamar') }}" class="btn btn-secondary btn-lg rounded-pill px-5 py-3 fw-bold fs-4">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const inputTarif = document.getElementById('inputTarifCreate');
        const previewRupiah = document.getElementById('previewRupiahCreate');

        function formatRupiah(nilai) {
            const angka = parseInt(nilai, 10);
            if (isNaN(angka)) return 'Rp0';
            return 'Rp' + angka.toLocaleString('id-ID');
        }

        if (inputTarif && previewRupiah) {
            previewRupiah.textContent = formatRupiah(inputTarif.value);
            inputTarif.addEventListener('input', function () {
                previewRupiah.textContent = formatRupiah(this.value);
            });
        }

        // DITAMBAHKAN REVISI KAMAR 1: Perbarui daftar posisi slot saat lantai denah diganti
        const slotPerLantai = @json($slotTersediaPerLantai ?? [1 => [], 2 => []]);
        const selectLantai = document.getElementById('pilihLantaiDenah');
        const selectSlot = document.getElementById('pilihSlotDenah');

        function perbaruiOpsiSlot(pertahankanSlotAwal) {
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
            perbaruiOpsiSlot(true);
            selectLantai.addEventListener('change', function () {
                perbaruiOpsiSlot(false);
            });
        }

        // DITAMBAHKAN REVISI KAMAR 1: Tampilkan/sembunyikan detail booking saat saklar diubah
        const switchBooking = document.getElementById('switchBookingAktif');
        const areaBooking = document.getElementById('areaDetailBooking');
        if (switchBooking && areaBooking) {
            switchBooking.addEventListener('change', function () {
                areaBooking.classList.toggle('d-none', !this.checked);
            });
        }

        const inputFoto = document.getElementById('inputFoto');
        const previewContainer = document.getElementById('previewContainer');

        if (inputFoto) {
            inputFoto.addEventListener('change', function (e) {
                const existingPreviews = previewContainer.querySelectorAll('.preview-item');
                existingPreviews.forEach(el => el.remove());

                if (this.files && this.files.length > 0) {
                    previewContainer.classList.remove('d-none');
                    
                    Array.from(this.files).forEach((file, index) => {
                        const reader = new FileReader();
                        reader.onload = function (e) {
                            const col = document.createElement('div');
                            col.className = 'col-md-4 col-sm-6 preview-item';
                            col.innerHTML = `
                                <div class="card border shadow-sm rounded-4 p-2 text-center">
                                    <img src="${e.target.result}" class="rounded-3 object-fit-cover">
                                    <span class="small text-muted mt-1">Foto ${index + 1} ${index === 0 ? '(Sampul Utama)' : ''}</span>
                                </div>
                            `;
                            previewContainer.appendChild(col);
                        }
                        reader.readAsDataURL(file);
                    });
                } else {
                    previewContainer.classList.add('d-none');
                }
            });
        }
    });
</script>
@endsection