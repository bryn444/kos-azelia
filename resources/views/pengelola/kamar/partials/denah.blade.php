{{--
  NAMA FILE: resources/views/pengelola/kamar/partials/denah.blade.php
  FUNGSI: Menampilkan komponen parsial denah SVG interaktif kamar di panel pengelola.
  HALAMAN: Panel Pengelola - Modul Kamar.
  CARA MENGUBAH: Sesuaikan struktur SVG atau skrip interaksi denah di sini.
--}}

{{--
  NAMA FILE: resources/views/pengelola/kamar/partials/denah.blade.php (DITAMBAHKAN REVISI KAMAR 2 & REVISI KAMAR 3)
  FUNGSI: Menyediakan kerangka HTML denah interaktif, panel detail kamar, bagian kamar belum dipetakan, dan mode daftar.
  HALAMAN: Panel Pengelola - Modul Kamar dan Halaman Publik Calon Penghuni (parameter $mode: 'pengelola' | 'publik').
  CARA MENGUBAH: Ubah struktur kerangka HTML di bawah ini sesuai kebutuhan tampilan.
--}}

@php
    // Mode menentukan apakah kontrol switch Denah/Daftar ditampilkan.
    $modeAktif = ($mode ?? 'pengelola') === 'publik' ? 'publik' : 'pengelola';
    $kelasPembungkusMode = $modeAktif === 'publik' ? ' denah--publik' : '';
@endphp

<div id="denahApp" class="denah-wrapper{{ $kelasPembungkusMode }}" data-mode="{{ $modeAktif }}">
    {{-- Toolbar mengatur lantai aktif, sorot kamar kosong, dan mode tampilan. --}}
    <div class="denah-toolbar">
        <div class="denah-toolbar-group">
            <div class="denah-tabs" role="tablist" aria-label="Pilih lantai denah">
                <button type="button" role="tab" id="denahTabLantai1" class="denah-tab-btn" data-lantai="1" aria-selected="true">
                    <span>Lantai 1</span>
                    <span id="denahBadgeLantai1" class="denah-tab-badge">0 kosong</span>
                </button>
                <button type="button" role="tab" id="denahTabLantai2" class="denah-tab-btn" data-lantai="2" aria-selected="false">
                    <span>Lantai 2</span>
                    <span id="denahBadgeLantai2" class="denah-tab-badge">0 kosong</span>
                </button>
            </div>

            <label class="denah-toggle-check" for="denahOnlyFree">
                <input type="checkbox" id="denahOnlyFree">
                <span>Sorot yang kosong</span>
            </label>
        </div>

        {{-- Switch Denah/Daftar hanya diperlukan pada panel pengelola. --}}
        @if ($modeAktif === 'pengelola')
            <div class="denah-mode-switch" role="group" aria-label="Pilihan mode tampilan">
                <button type="button" id="denahModeBtnDenah" class="denah-mode-btn is-active">Denah</button>
                <button type="button" id="denahModeBtnDaftar" class="denah-mode-btn">Daftar</button>
            </div>
        @endif
    </div>

    {{-- Area kiri menampilkan SVG dan area kanan menampilkan detail kamar. --}}
    <div id="denahInteractiveArea" class="denah-main-grid">
        <section class="denah-board" aria-label="Denah kamar per lantai">
            <div class="denah-board-head">
                <div id="denahFloorTitle" class="denah-board-title">Lantai 1</div>
                <div class="denah-legend">
                    <span class="denah-legend-item">
                        <i class="denah-swatch is-kosong" aria-hidden="true"></i>
                        <span>Kosong</span>
                    </span>
                    <span class="denah-legend-item">
                        <i class="denah-swatch is-booking" aria-hidden="true"></i>
                        <span>Dibooking</span>
                    </span>
                    <span class="denah-legend-item">
                        <i class="denah-swatch is-terisi" aria-hidden="true"></i>
                        <span>Terisi</span>
                    </span>
                    <span class="denah-legend-item">
                        <span class="denah-swatch-star" aria-hidden="true">★</span>
                        <span>Unggulan</span>
                    </span>
                </div>
            </div>

            <div class="denah-svg-scroll">
                <div id="denahSvgHost" class="denah-svg-host"></div>
            </div>

            <p class="denah-hint">Klik atau ketuk kamar pada denah untuk melihat detailnya.</p>
        </section>

        <aside id="denahDetailPanel" class="denah-detail-panel" aria-live="polite"></aside>
    </div>

    {{-- Bagian ini muncul untuk kamar yang belum memiliki slot denah. --}}
    <section id="denahUnassignedSection" class="denah-unassigned-section" hidden>
        <h3 class="denah-section-heading">Kamar yang belum ditempatkan di denah</h3>
        <div id="denahUnassignedGrid" class="denah-mini-grid"></div>
    </section>

    {{-- Tampilan daftar dipakai saat mode Daftar dipilih oleh pengelola. --}}
    <section id="denahListSection" class="denah-list-section" hidden>
        <h3 class="denah-section-heading">Daftar Semua Kamar</h3>
        <div id="denahListGrid" class="denah-mini-grid"></div>
    </section>
</div>