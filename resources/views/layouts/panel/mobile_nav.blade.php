{{--
  NAMA FILE: resources/views/layouts/panel/mobile_nav.blade.php
  FUNGSI: Navigasi bawah khusus perangkat mobile (HP) untuk pengelola dan pemilik kos.
  HALAMAN: Seluruh halaman panel versi layar kecil.
  CARA MENGUBAH: Ubah tautan menu navigasi bawah seluler di sini.
--}}

<nav class="mobile-bottom-nav d-lg-none bg-white border-top fixed-bottom py-2 px-3 shadow">
    <ul class="nav justify-content-around align-items-center mb-0">
        {{-- Navigasi bawah menampilkan maksimal lima menu sesuai peran pengguna. --}}
        @if(auth()->user()->role === 'pengelola')
            <li class="nav-item text-center"><a href="{{ route('pengelola.beranda') }}" class="nav-link fs-6 {{ request()->routeIs('pengelola.beranda') ? 'text-primary fw-bold' : 'text-dark' }}">Beranda</a></li>
            <li class="nav-item text-center"><a href="{{ route('pengelola.penghuni') }}" class="nav-link fs-6 {{ request()->routeIs('pengelola.penghuni*') ? 'text-primary fw-bold' : 'text-dark' }}">Penghuni</a></li>
            <li class="nav-item text-center"><a href="{{ route('pengelola.kamar') }}" class="nav-link fs-6 {{ request()->routeIs('pengelola.kamar*') ? 'text-primary fw-bold' : 'text-dark' }}">Kamar</a></li>
            <li class="nav-item text-center"><a href="{{ route('pengelola.pembayaran') }}" class="nav-link fs-6 {{ request()->routeIs('pengelola.pembayaran*') ? 'text-primary fw-bold' : 'text-dark' }}">Pembayaran</a></li>
            <li class="nav-item text-center"><a href="{{ route('pengelola.lainnya') }}" class="nav-link fs-6 {{ request()->routeIs('pengelola.lainnya*') ? 'text-primary fw-bold' : 'text-dark' }}">Lainnya</a></li>
        @elseif(auth()->user()->role === 'pemilik')
            {{-- Jumlah notifikasi pemilik ditampilkan pada item navigasi Notifikasi. --}}
            @php
                $jmlNotifMobile = (int) ($jumlahNotifBelumDibaca ?? 0);
            @endphp
            <li class="nav-item text-center"><a href="{{ route('pemilik.rekap') }}" class="nav-link fs-6 {{ request()->routeIs('pemilik.rekap') ? 'text-primary fw-bold' : 'text-dark' }}">Rekap</a></li>
            <li class="nav-item text-center"><a href="{{ route('pemilik.belum_bayar') }}" class="nav-link fs-6 {{ request()->routeIs('pemilik.belum_bayar*') ? 'text-primary fw-bold' : 'text-dark' }}">Belum Bayar</a></li>
            <li class="nav-item text-center"><a href="{{ route('pemilik.laporan') }}" class="nav-link fs-6 {{ request()->routeIs('pemilik.laporan*') ? 'text-primary fw-bold' : 'text-dark' }}">Laporan</a></li>
            {{-- ===== BAGIAN: MENU NOTIFIKASI PEMILIK DI NAVIGASI HP (TAHAP 10) ===== --}}
            <li class="nav-item text-center">
                <a href="{{ route('pemilik.notifikasi') }}" class="nav-link fs-6 {{ request()->routeIs('pemilik.notifikasi*') ? 'text-primary fw-bold' : 'text-dark' }}">
                    Notifikasi
                    <span class="badge rounded-pill bg-danger ms-1 {{ $jmlNotifMobile > 0 ? '' : 'd-none' }}"
                          data-notif-badge
                          data-notif-url="{{ route('pemilik.notifikasi.hitung') }}"
                          data-notif-interval="{{ (int) config('kos.notifikasi.interval_polling_detik', 60) }}">
                        {{ $jmlNotifMobile > 9 ? '9+' : $jmlNotifMobile }}
                    </span>
                </a>
            </li>
            <li class="nav-item text-center"><a href="{{ route('pemilik.lainnya') }}" class="nav-link fs-6 {{ request()->routeIs('pemilik.lainnya*') ? 'text-primary fw-bold' : 'text-dark' }}">Lainnya</a></li>
        @endif
    </ul>
</nav>