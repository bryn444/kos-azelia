/**
 * NAMA FILE: public/js/notifikasi.js (DITAMBAHKAN TAHAP 10)
 * FUNGSI: Memperbarui lencana jumlah notifikasi belum dibaca milik pemilik secara berkala.
 * HALAMAN: Seluruh halaman panel pemilik (navbar, sidebar, mobile_nav).
 * CARA MENGUBAH: Sesuaikan interval atau selector lencana pada bagian "UBAH DI SINI".
 */

document.addEventListener('DOMContentLoaded', function () {
    // =========================================================================
    // UBAH DI SINI: Pengaturan pembaruan lencana notifikasi pemilik
    // =========================================================================
    const SELECTOR_LENCANA = '[data-notif-badge]';
    const URL_DEFAULT = '/pemilik/notifikasi/hitung';
    const INTERVAL_BAWAAN_DETIK = 60;
    // =========================================================================

    const daftarLencana = document.querySelectorAll(SELECTOR_LENCANA);
    if (!daftarLencana.length) {
        return;
    }

    const referensi = daftarLencana[0];
    const urlHitung = referensi.getAttribute('data-notif-url') || URL_DEFAULT;
    const intervalDetik = parseInt(referensi.getAttribute('data-notif-interval') || INTERVAL_BAWAAN_DETIK, 10);
    const intervalMs = Math.max(10, isNaN(intervalDetik) ? INTERVAL_BAWAAN_DETIK : intervalDetik) * 1000;

    let timerId = null;

    /**
     * Memperbarui tampilan angka lencana di sidebar, navbar, dan menu bawah HP.
     * Alasan: Menyembunyikan lencana saat 0 dan membatasi teks maksimal "9+".
     */
    function perbaruiTampilanLencana(jumlah) {
        const angka = parseInt(jumlah, 10) || 0;
        const teks = angka > 9 ? '9+' : String(angka);

        daftarLencana.forEach(function (el) {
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
     * Mengambil jumlah notifikasi belum dibaca dari endpoint JSON pemilik.notifikasi.hitung.
     * Alasan: Menjaga angka lencana tetap terbaru tanpa memuat ulang halaman.
     */
    function ambilJumlahNotifikasi() {
        if (document.hidden) {
            return;
        }

        fetch(urlHitung, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
            .then(function (respon) {
                if (!respon.ok) {
                    return null;
                }
                return respon.json();
            })
            .then(function (data) {
                if (data && typeof data.jumlah !== 'undefined') {
                    perbaruiTampilanLencana(data.jumlah);
                }
            })
            .catch(function () {
                // Abaikan gangguan jaringan sementara dan coba lagi pada siklus berikutnya
            });
    }

    /**
     * Memulai interval polling saat tab aktif.
     * Alasan: Menghemat permintaan jaringan saat pengguna berpindah ke tab lain.
     */
    function mulaiPolling() {
        if (timerId !== null) {
            return;
        }
        timerId = window.setInterval(ambilJumlahNotifikasi, intervalMs);
    }

    /**
     * Menghentikan interval polling saat tab tidak terlihat.
     * Alasan: Mencegah permintaan latar belakang ketika halaman disembunyikan.
     */
    function hentikanPolling() {
        if (timerId !== null) {
            window.clearInterval(timerId);
            timerId = null;
        }
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            hentikanPolling();
        } else {
            ambilJumlahNotifikasi();
            mulaiPolling();
        }
    });

    mulaiPolling();
});