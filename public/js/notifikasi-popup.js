/**
 * NAMA FILE: public/js/notifikasi-popup.js
 * FUNGSI: Menampilkan pop up (toast) untuk pesan flash dan notifikasi tersimpan, serta memperbarui lencana angka notifikasi di panel.
 * HALAMAN: Seluruh halaman panel pemilik dan pengelola.
 * CARA MENGUBAH: Sesuaikan nilai bawaan pada bagian "UBAH DI SINI" atau ubah konfigurasi di config/kos.php.
 */

(function () {
    'use strict';

    // =========================================================================
    // UBAH DI SINI: Pengaturan bawaan polling & durasi pop up (overridden oleh data-* wadah)
    // =========================================================================
    const INTERVAL_BAWAAN_DETIK = 30;
    const LAMA_TOAST_BAWAAN_DETIK = 8;
    const LAMA_POPUP_BAWAAN_DETIK = 12;
    const MAKS_POPUP_BAWAAN = 3;
    const BACKOFF_MAKS_MS = 300000; // 5 menit
    const KUNCI_STORAGE_SEJAK = 'kos_notif_waktu_server_v1';
    const KUNCI_STORAGE_TAMPIL = 'kos_notif_id_tampil_v1';
    const KUNCI_STORAGE_AWAL = 'kos_notif_ringkasan_awal_v1';
    // =========================================================================

    document.addEventListener('DOMContentLoaded', function () {
        const wadah = document.getElementById('wadah-popup');
        if (!wadah) {
            return;
        }

        const peran = wadah.getAttribute('data-peran') || 'pemilik';
        const urlHitung = wadah.getAttribute('data-url-hitung') || '';
        const urlDaftar = wadah.getAttribute('data-url-daftar') || '';

        const intervalDetik = parseInt(wadah.getAttribute('data-interval-detik') || INTERVAL_BAWAAN_DETIK, 10);
        const intervalMs = Math.max(10, isNaN(intervalDetik) ? INTERVAL_BAWAAN_DETIK : intervalDetik) * 1000;

        const lamaToastDetik = parseInt(wadah.getAttribute('data-lama-toast-detik') || LAMA_TOAST_BAWAAN_DETIK, 10);
        const lamaToastMs = Math.max(3, isNaN(lamaToastDetik) ? LAMA_TOAST_BAWAAN_DETIK : lamaToastDetik) * 1000;

        const lamaPopupDetik = parseInt(wadah.getAttribute('data-lama-popup-detik') || LAMA_POPUP_BAWAAN_DETIK, 10);
        const lamaPopupMs = Math.max(4, isNaN(lamaPopupDetik) ? LAMA_POPUP_BAWAAN_DETIK : lamaPopupDetik) * 1000;

        const maksPopup = Math.max(1, parseInt(wadah.getAttribute('data-maks-popup') || MAKS_POPUP_BAWAAN, 10) || MAKS_POPUP_BAWAAN);

        let timerPolling = null;
        let jedaGagalMs = intervalMs;
        let pollingDihentikan = false;
        let panggilanPertamaSelesai = false;

        /**
         * Membaca array ID notifikasi yang sudah pernah ditampilkan pada sesi browser ini.
         * Alasan: Mencegah pop up notifikasi yang sama muncul berulang kali.
         */
        function bacaIdSudahTampil() {
            try {
                const raw = sessionStorage.getItem(KUNCI_STORAGE_TAMPIL);
                const parsed = raw ? JSON.parse(raw) : [];
                return Array.isArray(parsed) ? parsed : [];
            } catch (e) {
                return [];
            }
        }

        /**
         * Menyimpan ID notifikasi ke sessionStorage dengan batas 100 entri terbaru.
         * Alasan: Menjaga ukuran penyimpanan sesi tetap ringan.
         */
        function catatIdSudahTampil(id) {
            if (!id) return;
            const daftar = bacaIdSudahTampil();
            if (daftar.indexOf(String(id)) === -1) {
                daftar.push(String(id));
                const dipotong = daftar.slice(-100);
                try {
                    sessionStorage.setItem(KUNCI_STORAGE_TAMPIL, JSON.stringify(dipotong));
                } catch (e) {
                    // Abaikan jika sessionStorage tidak tersedia
                }
            }
        }

        /**
         * Membaca waktu_server terakhir dari sessionStorage.
         * Alasan: Menjadi acuan parameter ?sejak= agar hanya notifikasi baru yang dipop-up.
         */
        function bacaWaktuServerTerakhir() {
            try {
                return sessionStorage.getItem(KUNCI_STORAGE_SEJAK) || '';
            } catch (e) {
                return '';
            }
        }

        /**
         * Menyimpan waktu_server terbaru ke sessionStorage.
         * Alasan: Memastikan siklus polling berikutnya mengambil notifikasi setelah stempel waktu ini.
         */
        function simpanWaktuServerTerakhir(waktuIso) {
            if (!waktuIso) return;
            try {
                sessionStorage.setItem(KUNCI_STORAGE_SEJAK, String(waktuIso));
            } catch (e) {
                // Abaikan jika sessionStorage tidak tersedia
            }
        }

        /**
         * Memperbarui semua elemen lencana jumlah notifikasi belum dibaca di halaman.
         * Alasan: Menyamakan angka lencana di navbar dari satu sumber data polling.
         */
        function perbaruiLencana(jumlah) {
            const angka = parseInt(jumlah, 10) || 0;
            const teks = angka > 9 ? '9+' : String(angka);
            const badges = document.querySelectorAll('[data-notif-badge]');

            badges.forEach(function (el) {
                if (angka > 0) {
                    el.textContent = teks;
                    el.classList.remove('d-none');
                } else {
                    el.textContent = '0';
                    el.classList.add('d-none');
                }
            });
        }

        /**
         * Membuat elemen ikon SVG sesuai jenis pop up (centang, silang, segitiga, huruf i).
         * Alasan: Menyampaikan jenis status lewat bentuk ikon selain warna.
         */
        function buatIkonSvg(jenis) {
            const ns = 'http://www.w3.org/2000/svg';
            const svg = document.createElementNS(ns, 'svg');
            svg.setAttribute('width', '20');
            svg.setAttribute('height', '20');
            svg.setAttribute('viewBox', '0 0 24 24');
            svg.setAttribute('fill', 'none');
            svg.setAttribute('stroke', 'currentColor');
            svg.setAttribute('stroke-width', '2.4');
            svg.setAttribute('aria-hidden', 'true');

            if (jenis === 'sukses') {
                const path = document.createElementNS(ns, 'path');
                path.setAttribute('d', 'M20 6L9 17l-5-5');
                svg.appendChild(path);
            } else if (jenis === 'error') {
                const l1 = document.createElementNS(ns, 'line');
                l1.setAttribute('x1', '18');
                l1.setAttribute('y1', '6');
                l1.setAttribute('x2', '6');
                l1.setAttribute('y2', '18');
                const l2 = document.createElementNS(ns, 'line');
                l2.setAttribute('x1', '6');
                l2.setAttribute('y1', '6');
                l2.setAttribute('x2', '18');
                l2.setAttribute('y2', '18');
                svg.appendChild(l1);
                svg.appendChild(l2);
            } else if (jenis === 'peringatan') {
                const poly = document.createElementNS(ns, 'polygon');
                poly.setAttribute('points', '12 3 2 20 22 20');
                const line = document.createElementNS(ns, 'line');
                line.setAttribute('x1', '12');
                line.setAttribute('y1', '9');
                line.setAttribute('x2', '12');
                line.setAttribute('y2', '14');
                const dot = document.createElementNS(ns, 'circle');
                dot.setAttribute('cx', '12');
                dot.setAttribute('cy', '17.5');
                dot.setAttribute('r', '1');
                svg.appendChild(poly);
                svg.appendChild(line);
                svg.appendChild(dot);
            } else {
                const circle = document.createElementNS(ns, 'circle');
                circle.setAttribute('cx', '12');
                circle.setAttribute('cy', '12');
                circle.setAttribute('r', '10');
                const line = document.createElementNS(ns, 'line');
                line.setAttribute('x1', '12');
                line.setAttribute('y1', '11');
                line.setAttribute('x2', '12');
                line.setAttribute('y2', '17');
                const dot = document.createElementNS(ns, 'circle');
                dot.setAttribute('cx', '12');
                dot.setAttribute('cy', '7.5');
                dot.setAttribute('r', '1');
                svg.appendChild(circle);
                svg.appendChild(line);
                svg.appendChild(dot);
            }

            return svg;
        }

        /**
         * Menutup kartu pop up dan membersihkan timer terkait.
         * Alasan: Mengelola siklus hidup kartu secara bersih tanpa kebocoran interval.
         */
        function tutupKartu(kartu) {
            if (!kartu || !kartu.parentNode) {
                return;
            }
            if (kartu._timerId) {
                window.clearTimeout(kartu._timerId);
                kartu._timerId = null;
            }
            kartu.remove();
        }

        /**
         * Menampilkan satu kartu pop up ke dalam wadah tunggal dengan batas tumpukan maksimal.
         * Alasan: Menjaga layar tetap rapi, aksesibel, dan mendukung jeda timer saat hover/fokus serta tutup dengan Esc.
         */
        function tampilkanKartu(opsi) {
            const jenisValid = ['sukses', 'error', 'peringatan', 'info'];
            const jenis = jenisValid.indexOf(opsi.jenis) !== -1 ? opsi.jenis : 'info';
            const judul = String(opsi.judul || '');
            const pesan = String(opsi.pesan || '');
            const aksi = opsi.aksi && opsi.aksi.url ? opsi.aksi : null;
            const tetapTerbuka = Boolean(opsi.tetapTerbuka);
            const durasiMs = typeof opsi.durasiMs === 'number' ? opsi.durasiMs : lamaToastMs;

            // Batasi maksimal tumpukan kartu pop up dengan mengganti kartu terlama
            const kartuAktif = wadah.querySelectorAll('.popup-kartu');
            while (kartuAktif.length >= maksPopup && wadah.firstElementChild) {
                tutupKartu(wadah.firstElementChild);
                break;
            }

            const kartu = document.createElement('div');
            kartu.className = 'popup-kartu popup-kartu--' + jenis;
            kartu.setAttribute('role', jenis === 'error' ? 'alert' : 'status');
            kartu.setAttribute('aria-live', jenis === 'error' ? 'assertive' : 'polite');

            const barisAtas = document.createElement('div');
            barisAtas.className = 'popup-baris-atas';

            const ikon = document.createElement('div');
            ikon.className = 'popup-ikon';
            ikon.appendChild(buatIkonSvg(jenis));

            const konten = document.createElement('div');
            konten.className = 'popup-konten';

            if (judul) {
                const elJudul = document.createElement('div');
                elJudul.className = 'popup-judul';
                elJudul.textContent = judul;
                konten.appendChild(elJudul);
            }

            const elPesan = document.createElement('p');
            elPesan.className = 'popup-pesan';
            elPesan.textContent = pesan;
            konten.appendChild(elPesan);

            barisAtas.appendChild(ikon);
            barisAtas.appendChild(konten);
            kartu.appendChild(barisAtas);

            const barisAksi = document.createElement('div');
            barisAksi.className = 'popup-aksi-baris';

            if (aksi) {
                const tautanLihat = document.createElement('a');
                tautanLihat.href = aksi.url;
                tautanLihat.className = 'popup-tombol popup-tombol--utama';
                tautanLihat.textContent = aksi.label || 'Lihat';
                barisAksi.appendChild(tautanLihat);
            }

            const tombolTutup = document.createElement('button');
            tombolTutup.type = 'button';
            tombolTutup.className = 'popup-tombol popup-tombol--tutup';
            tombolTutup.textContent = 'Tutup';
            tombolTutup.addEventListener('click', function () {
                tutupKartu(kartu);
            });
            barisAksi.appendChild(tombolTutup);

            kartu.appendChild(barisAksi);

            // Timer hitung mundur otomatis yang bisa dijeda saat hover/fokus
            let sisaMs = durasiMs;
            let waktuMulai = Date.now();
            let dijeda = false;

            const harusOtomatisTutup = !tetapTerbuka && jenis !== 'error' && jenis !== 'peringatan';

            // Menjadwalkan penutupan otomatis dan memulai ulang setelah timer dijeda.
            function jadwalTutup() {
                if (!harusOtomatisTutup || dijeda) return;
                waktuMulai = Date.now();
                if (kartu._timerId) {
                    window.clearTimeout(kartu._timerId);
                }
                kartu._timerId = window.setTimeout(function () {
                    tutupKartu(kartu);
                }, sisaMs);
            }

            // Menyimpan sisa waktu saat pengguna mengarahkan pointer atau fokus ke kartu.
            function jedaTimer() {
                if (!harusOtomatisTutup || dijeda) return;
                dijeda = true;
                if (kartu._timerId) {
                    window.clearTimeout(kartu._timerId);
                    kartu._timerId = null;
                }
                sisaMs = Math.max(1000, sisaMs - (Date.now() - waktuMulai));
            }

            // Melanjutkan hitung mundur dengan sisa waktu yang tersimpan.
            function lanjutTimer() {
                if (!harusOtomatisTutup || !dijeda) return;
                dijeda = false;
                jadwalTutup();
            }

            kartu.addEventListener('mouseenter', jedaTimer);
            kartu.addEventListener('mouseleave', lanjutTimer);
            kartu.addEventListener('focusin', jedaTimer);
            kartu.addEventListener('focusout', function (ev) {
                if (!kartu.contains(ev.relatedTarget)) {
                    lanjutTimer();
                }
            });

            wadah.appendChild(kartu);
            jadwalTutup();

            return kartu;
        }

        // Ekspos fungsi global window.KosToast.tampil({jenis, judul, pesan, aksi})
        window.KosToast = {
            tampil: function (opsi) {
                if (!opsi || typeof opsi !== 'object') return null;
                return tampilkanKartu(opsi);
            }
        };

        // Tutup kartu pop up teratas dengan tombol Escape
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') {
                const daftarKartu = wadah.querySelectorAll('.popup-kartu');
                if (daftarKartu.length > 0) {
                    tutupKartu(daftarKartu[daftarKartu.length - 1]);
                }
            }
        });

        /**
         * Memproses data flash dari <script type="application/json" id="data-flash">.
         * Alasan: Menampilkan hasil aksi server sebagai toast tanpa mengubah controller atau memakai innerHTML.
         */
        function prosesFlashAwal() {
            const skripFlash = document.getElementById('data-flash');
            if (!skripFlash) return;

            let daftarFlash = [];
            try {
                daftarFlash = JSON.parse(skripFlash.textContent || '[]');
            } catch (e) {
                daftarFlash = [];
            }

            if (!Array.isArray(daftarFlash)) return;

            daftarFlash.forEach(function (item) {
                if (!item || !item.pesan) return;
                const jenis = item.jenis === 'error' ? 'error' : (item.jenis === 'info' ? 'info' : 'sukses');
                const judulMap = {
                    sukses: 'Berhasil',
                    error: 'Terjadi Kesalahan',
                    info: 'Informasi'
                };
                window.KosToast.tampil({
                    jenis: jenis,
                    judul: judulMap[jenis],
                    pesan: String(item.pesan),
                    durasiMs: lamaToastMs
                });
            });
        }

        /**
         * Mengambil status notifikasi terbaru dan item pop up baru dari endpoint JSON.
         * Alasan: Memperbarui lencana dan menampilkan notifikasi baru atau ringkasan awal sekali per sesi.
         */
        function periksaNotifikasi(isPanggilanPertama) {
            if (pollingDihentikan || !urlHitung || document.hidden) {
                return;
            }

            let targetUrl = urlHitung;
            const sejak = !isPanggilanPertama ? bacaWaktuServerTerakhir() : '';
            if (sejak) {
                const pemisah = targetUrl.indexOf('?') === -1 ? '?' : '&';
                targetUrl = targetUrl + pemisah + 'sejak=' + encodeURIComponent(sejak);
            }

            fetch(targetUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            })
                .then(function (respon) {
                    if (respon.status === 401 || respon.status === 403 || respon.status === 419) {
                        pollingDihentikan = true;
                        if (timerPolling !== null) {
                            window.clearInterval(timerPolling);
                            timerPolling = null;
                        }
                        return null;
                    }
                    if (!respon.ok) {
                        throw new Error('Gagal memuat notifikasi');
                    }
                    return respon.json();
                })
                .then(function (data) {
                    if (!data) return;

                    jedaGagalMs = intervalMs;

                    const belumDibaca = typeof data.belum_dibaca !== 'undefined'
                        ? parseInt(data.belum_dibaca, 10) || 0
                        : (parseInt(data.jumlah, 10) || 0);

                    perbaruiLencana(belumDibaca);

                    if (data.waktu_server) {
                        simpanWaktuServerTerakhir(data.waktu_server);
                    }

                    // Panggilan pertama: tampilkan satu ringkasan bila belum_dibaca > 0 sekali per sesi browser
                    if (!panggilanPertamaSelesai) {
                        panggilanPertamaSelesai = true;
                        let sudahRingkasSesi = false;
                        try {
                            sudahRingkasSesi = sessionStorage.getItem(KUNCI_STORAGE_AWAL) === '1';
                        } catch (e) {
                            sudahRingkasSesi = false;
                        }

                        if (belumDibaca > 0 && !sudahRingkasSesi && urlDaftar) {
                            try {
                                sessionStorage.setItem(KUNCI_STORAGE_AWAL, '1');
                            } catch (e) {
                                // Abaikan jika sessionStorage tidak tersedia
                            }

                            window.KosToast.tampil({
                                jenis: 'info',
                                judul: peran === 'pengelola' ? 'Pengingat Belum Dibaca' : 'Notifikasi Belum Dibaca',
                                pesan: 'Ada ' + belumDibaca + ' notifikasi belum dibaca',
                                aksi: {
                                    label: 'Lihat',
                                    url: urlDaftar
                                },
                                durasiMs: lamaPopupMs
                            });
                        }
                        return;
                    }

                    // Panggilan berikutnya: tampilkan item baru maksimal 3 yang belum pernah muncul di sesi ini
                    const daftarBaru = Array.isArray(data.baru) ? data.baru : [];
                    const sudahTampil = bacaIdSudahTampil();

                    daftarBaru.slice(0, maksPopup).forEach(function (item) {
                        if (!item || !item.id) return;
                        const idStr = String(item.id);
                        if (sudahTampil.indexOf(idStr) !== -1) {
                            return;
                        }
                        catatIdSudahTampil(idStr);

                        const prioritas = String(item.prioritas || 'normal');
                        const isTinggi = prioritas === 'tinggi';

                        window.KosToast.tampil({
                            jenis: isTinggi ? 'peringatan' : 'info',
                            judul: item.judul || 'Notifikasi Baru',
                            pesan: item.pesan || '',
                            aksi: item.url_buka ? { label: 'Lihat', url: item.url_buka } : null,
                            tetapTerbuka: isTinggi,
                            durasiMs: lamaPopupMs
                        });
                    });
                })
                .catch(function () {
                    if (pollingDihentikan) return;
                    // Jeda berlipat saat gagal, maksimal 5 menit
                    jedaGagalMs = Math.min(BACKOFF_MAKS_MS, jedaGagalMs * 2);
                });
        }

        function mulaiPolling() {
            if (pollingDihentikan || timerPolling !== null) return;
            timerPolling = window.setInterval(function () {
                periksaNotifikasi(false);
            }, jedaGagalMs);
        }

        function hentikanPolling() {
            if (timerPolling !== null) {
                window.clearInterval(timerPolling);
                timerPolling = null;
            }
        }

        document.addEventListener('visibilitychange', function () {
            if (pollingDihentikan) return;
            if (document.hidden) {
                hentikanPolling();
            } else {
                periksaNotifikasi(false);
                mulaiPolling();
            }
        });

        prosesFlashAwal();
        periksaNotifikasi(true);
        mulaiPolling();
    });
})();