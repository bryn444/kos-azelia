<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Panel Kos Azelia')</title>
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Panel Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css/panel.css') }}">
    {{-- ===== BAGIAN: CSS POP UP & TOAST NOTIFIKASI (DITAMBAHKAN TAHAP 10B) ===== --}}
    @auth
        <link rel="stylesheet" href="{{ asset('css/notifikasi-popup.css') }}">
    @endauth
    @yield('styles')
</head>
<body>

    <div class="panel-wrapper">
        <!-- Sidebar untuk Laptop/Desktop -->
        @include('layouts.panel.sidebar')

        <div class="main-content-area">
            <!-- Navbar Atas -->
            @include('layouts.panel.navbar')

            <!-- Container Konten Utama -->
            <main class="container-fluid py-4 px-3 px-md-4">
                {{-- ===== BAGIAN: DATA FLASH UNTUK TOAST & CADANGAN NOSCRIPT (DITAMBAHKAN TAHAP 10B) ===== --}}
                @auth
                    @php
                        $flashData = [];
                        if (session()->has('sukses')) {
                            $flashData[] = ['jenis' => 'sukses', 'pesan' => (string) session('sukses')];
                        }
                        if (session()->has('error')) {
                            $flashData[] = ['jenis' => 'error', 'pesan' => (string) session('error')];
                        }
                        if (session()->has('info')) {
                            $flashData[] = ['jenis' => 'info', 'pesan' => (string) session('info')];
                        }
                    @endphp
                    <script type="application/json" id="data-flash">{!! json_encode($flashData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
                @endauth

                <noscript>
                    @if(session('sukses'))
                        <div class="alert alert-success fs-5 p-4 rounded-4 shadow-sm mb-4">
                            {{ session('sukses') }}
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger fs-5 p-4 rounded-4 shadow-sm mb-4">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if(session('info'))
                        <div class="alert alert-info fs-5 p-4 rounded-4 shadow-sm mb-4">
                            {{ session('info') }}
                        </div>
                    @endif
                </noscript>

                @yield('content')
            </main>

            <!-- Footer -->
            @include('layouts.panel.footer')
        </div>
    </div>

    {{-- ===== BAGIAN: WADAH POP UP TUNGGAL (DITAMBAHKAN TAHAP 10B) ===== --}}
    @auth
        @php
            $peranPengguna = auth()->user()->isPengelola() ? 'pengelola' : 'pemilik';
            $urlHitungNotif = $peranPengguna === 'pengelola'
                ? route('pengelola.notifikasi.hitung')
                : route('pemilik.notifikasi.hitung');
            $urlDaftarNotif = $peranPengguna === 'pengelola'
                ? route('pengelola.notifikasi')
                : route('pemilik.notifikasi');
            $lamaPopupDetik = $peranPengguna === 'pengelola'
                ? (int) config('kos.notifikasi.lama_popup_detik_pengelola', 20)
                : (int) config('kos.notifikasi.lama_popup_detik_pemilik', 12);
        @endphp
        <div id="wadah-popup"
             role="region"
             aria-label="Pemberitahuan"
             aria-live="polite"
             data-peran="{{ $peranPengguna }}"
             data-url-hitung="{{ $urlHitungNotif }}"
             data-url-daftar="{{ $urlDaftarNotif }}"
             data-interval-detik="{{ (int) config('kos.notifikasi.interval_popup_detik', 30) }}"
             data-lama-toast-detik="{{ (int) config('kos.notifikasi.lama_toast_detik', 8) }}"
             data-lama-popup-detik="{{ $lamaPopupDetik }}"
             data-maks-popup="{{ (int) config('kos.notifikasi.maks_popup', 3) }}"></div>
    @endauth

    <!-- Bilah Menu Bawah Khusus HP (Maksimal 5 Item) -->
    @include('layouts.panel.mobile_nav')

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    {{-- ===== BAGIAN: SKRIP POP UP & NOTIFIKASI TERGABUNG (DITAMBAHKAN TAHAP 10B) ===== --}}
    @auth
        <script src="{{ asset('js/notifikasi-popup.js') }}" defer></script>
    @endauth
    @yield('scripts')
</body>
</html>