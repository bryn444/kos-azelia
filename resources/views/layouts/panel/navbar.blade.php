{{--
  NAMA FILE: resources/views/layouts/panel/navbar.blade.php
  FUNGSI: Bilah navigasi atas (navbar) panel pengelola dan pemilik, memuat lencana notifikasi dan menu profil.
  HALAMAN: Seluruh halaman panel.
  CARA MENGUBAH: Ubah menu dropdown akun atau tautan navbar atas di sini.
--}}

<nav class="navbar navbar-expand navbar-light bg-white border-bottom px-4 py-3 shadow-sm">
    <div class="container-fluid px-0">
        <span class="navbar-brand fw-bold text-primary fs-4">Sistem Informasi Kos Azelia</span>
        <ul class="navbar-nav ms-auto align-items-center gap-2">
            {{-- Notifikasi dan profil ditampilkan dengan menu yang sesuai peran. --}}
            {{-- ===== BAGIAN: TAUTAN NOTIFIKASI PEMILIK DI NAVBAR (TAHAP 10) ===== --}}
            {{-- Pemilik memakai teks notifikasi serta lencana jumlah belum dibaca. --}}
            @if(auth()->user()->role === 'pemilik')
                @php
                    $jmlNotifNav = (int) ($jumlahNotifBelumDibaca ?? 0);
                @endphp
                <li class="nav-item">
                    <a href="{{ route('pemilik.notifikasi') }}"
                       class="nav-link fs-5 fw-semibold text-dark d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill {{ request()->routeIs('pemilik.notifikasi*') ? 'text-primary fw-bold' : '' }}">
                        <span>Notifikasi</span>
                        <span class="badge rounded-pill bg-danger {{ $jmlNotifNav > 0 ? '' : 'd-none' }}"
                              data-notif-badge
                              data-notif-url="{{ route('pemilik.notifikasi.hitung') }}"
                              data-notif-interval="{{ (int) config('kos.notifikasi.interval_polling_detik', 60) }}">
                            {{ $jmlNotifNav > 9 ? '9+' : $jmlNotifNav }}
                        </span>
                    </a>
                </li>
            @endif

            {{-- ===== BAGIAN: LONCENG NOTIFIKASI PENGELOLA DI NAVBAR (DITAMBAHKAN TAHAP 10B) ===== --}}
            {{-- Pengelola memakai ikon lonceng dan endpoint polling khusus. --}}
            @if(auth()->user()->isPengelola())
                @php
                    $jmlNotifPengelola = (int) ($jumlahNotifBelumDibaca ?? 0);
                @endphp
                <li class="nav-item">
                    <a href="{{ route('pengelola.notifikasi') }}"
                       aria-label="Notifikasi Pengelola"
                       class="nav-link fs-5 fw-bold text-dark d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill notif-lonceng-link {{ request()->routeIs('pengelola.notifikasi*') ? 'text-primary' : '' }}">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        <span>Notifikasi</span>
                        <span class="badge rounded-pill bg-danger {{ $jmlNotifPengelola > 0 ? '' : 'd-none' }}"
                              data-notif-badge
                              data-notif-url="{{ route('pengelola.notifikasi.hitung') }}"
                              data-notif-interval="{{ (int) config('kos.notifikasi.interval_popup_detik', 30) }}">
                            {{ $jmlNotifPengelola > 9 ? '9+' : $jmlNotifPengelola }}
                        </span>
                    </a>
                </li>
            @endif

            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle fs-5 text-dark fw-medium" href="#" role="button" data-bs-toggle="dropdown">
                    {{ auth()->user()->nama_lengkap ?? 'Pengguna' }} ({{ ucfirst(auth()->user()->role) }})
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-4 p-2">
                    <li><a class="dropdown-item py-2 fs-5 rounded-3" href="{{ route('password.change') }}">Ganti Kata Sandi</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item py-2 fs-5 text-danger rounded-3">Keluar</button>
                        </form>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</nav>