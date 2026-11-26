<nav class="navbar navbar-expand navbar-light bg-white border-bottom px-4 py-3 shadow-sm">
    <div class="container-fluid px-0">
        <span class="navbar-brand fw-bold text-primary fs-4">Sistem Informasi Kos Azelia</span>
        <ul class="navbar-nav ms-auto align-items-center gap-2">
            {{-- ===== BAGIAN: TAUTAN NOTIFIKASI PEMILIK DI NAVBAR (TAHAP 10) ===== --}}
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

{{-- ===== BAGIAN: SKRIP PEMBARUAN OTOMATIS LENCANA NOTIFIKASI PEMILIK (TAHAP 10) ===== --}}
@if(auth()->user()->role === 'pemilik')
    <script src="{{ asset('js/notifikasi.js') }}" defer></script>
@endif