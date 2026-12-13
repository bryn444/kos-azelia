/**
 * NAMA FILE: public/js/publik.js
 * FUNGSI: Mengelola pengiriman pertanyaan Tanya Asisten dan slider foto hero publik.
 * HALAMAN: Halaman Tanya Asisten dan Beranda Publik.
 * CARA MENGUBAH: Sesuaikan pesan validasi atau selector elemen pada bagian awal file.
 */

// Bagian ini mengirim pertanyaan lewat AJAX dan menampilkan jawaban tanpa memuat ulang halaman.
    // DITAMBAHKAN TAHAP 11: Indikator mengetik, status tombol saat memuat, sumber kecil, WhatsApp aman, dan pesan error ramah
    // Pesan berikut dipakai untuk validasi, batas permintaan, dan kegagalan layanan.
    const PESAN_VALIDASI_PERTANYAAN = 'Pertanyaan tidak boleh kosong atau lebih dari 200 karakter.';
    const PESAN_TERLALU_BANYAK = 'Terlalu banyak pertanyaan, coba lagi sebentar.';
    const PESAN_TIDAK_TERSEDIA = 'Asisten sedang tidak tersedia, silakan coba lagi.';

    const formTanya = document.getElementById('formTanyaAsisten');
    const inputPertanyaan = document.getElementById('inputPertanyaan');
    const btnKirimPertanyaan = document.getElementById('btnKirimPertanyaan');
    const kotakJawaban = document.getElementById('kotakJawabanAsisten');
    const teksJawaban = document.getElementById('teksJawabanAsisten');
    const sumberJawaban = document.getElementById('sumberJawabanAsisten');
    const wadahWaJawaban = document.getElementById('wadahWaJawabanAsisten');
    const tautanWaJawaban = document.getElementById('tautanWaJawabanAsisten');
    const indikatorMengetik = document.getElementById('indikatorMengetikAsisten');
    const teksMengetik = document.getElementById('teksMengetikAsisten');
    const btnCepat = document.querySelectorAll('.btn-pertanyaan-cepat');

    /**
     * Menampilkan pesan teks biasa ke kotak jawaban asisten tanpa menggunakan innerHTML.
     * Alasan: Mencegah penyisipan HTML berbahaya dan menjaga konsistensi tampilan.
     */
    function tampilkanHasilAsisten(jawabanTeks, daftarSumber, waUrl) {
        if (!kotakJawaban || !teksJawaban) return;

        teksJawaban.textContent = jawabanTeks || '';

        if (sumberJawaban) {
            const sumberValid = Array.isArray(daftarSumber)
                ? daftarSumber.map(function (s) { return String(s || '').trim(); }).filter(Boolean)
                : [];

            if (sumberValid.length > 0) {
                sumberJawaban.textContent = 'Sumber: ' + sumberValid.join(', ');
                sumberJawaban.classList.remove('d-none');
            } else {
                sumberJawaban.textContent = '';
                sumberJawaban.classList.add('d-none');
            }
        }

        if (wadahWaJawaban && tautanWaJawaban) {
            if (typeof waUrl === 'string' && /^https:\/\/wa\.me\//i.test(waUrl.trim())) {
                tautanWaJawaban.setAttribute('href', waUrl.trim());
                tautanWaJawaban.setAttribute('target', '_blank');
                tautanWaJawaban.setAttribute('rel', 'noopener noreferrer');
                tautanWaJawaban.textContent = 'Tanya lewat WhatsApp';
                wadahWaJawaban.classList.remove('d-none');
            } else {
                tautanWaJawaban.setAttribute('href', '#');
                tautanWaJawaban.textContent = '';
                wadahWaJawaban.classList.add('d-none');
            }
        }

        kotakJawaban.classList.remove('d-none');
        kotakJawaban.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    /**
     * Mengatur status indikator "Asisten sedang mengetik..." dan tombol kirim.
     * Alasan: Memberi umpan balik visual dan mencegah pengiriman ganda saat permintaan sedang diproses.
     */
    function aturStatusMemuat(sedangMemuat) {
        if (btnKirimPertanyaan) {
            btnKirimPertanyaan.disabled = sedangMemuat;
            btnKirimPertanyaan.textContent = sedangMemuat ? 'Mengirim...' : 'Kirim Pertanyaan';
        }
        if (indikatorMengetik) {
            if (teksMengetik) {
                teksMengetik.textContent = 'Asisten sedang mengetik...';
            }
            indikatorMengetik.classList.toggle('d-none', !sedangMemuat);
        }
    }

    if (btnCepat && inputPertanyaan) {
        btnCepat.forEach(function (btn) {
            btn.addEventListener('click', function () {
                inputPertanyaan.value = this.getAttribute('data-query') || '';
                inputPertanyaan.focus();
            });
        });
    }

    if (formTanya && inputPertanyaan) {
        formTanya.addEventListener('submit', function (e) {
            e.preventDefault();
            const query = inputPertanyaan.value.trim();

            if (!query || query.length > 200) {
                tampilkanHasilAsisten(PESAN_VALIDASI_PERTANYAAN, [], null);
                inputPertanyaan.focus();
                return;
            }

            const tokenInput = formTanya.querySelector('input[name="_token"]');
            const formData = new FormData();
            formData.append('pertanyaan', query);
            if (tokenInput) {
                formData.append('_token', tokenInput.value);
            }

            aturStatusMemuat(true);

            fetch(formTanya.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(function (res) {
                if (res.status === 422) {
                    throw new Error(PESAN_VALIDASI_PERTANYAAN);
                }
                if (res.status === 429) {
                    throw new Error(PESAN_TERLALU_BANYAK);
                }
                if (!res.ok) {
                    throw new Error(PESAN_TIDAK_TERSEDIA);
                }
                return res.json();
            })
            .then(function (data) {
                const teks = data && typeof data.jawaban === 'string' && data.jawaban.trim() !== ''
                    ? data.jawaban
                    : PESAN_TIDAK_TERSEDIA;
                const sumber = data && Array.isArray(data.sumber) ? data.sumber : [];
                const waUrl = data && typeof data.wa_url === 'string' ? data.wa_url : null;

                tampilkanHasilAsisten(teks, sumber, waUrl);
            })
            .catch(function (err) {
                const pesan = (err && err.message) ? err.message : PESAN_TIDAK_TERSEDIA;
                tampilkanHasilAsisten(pesan, [], null);
            })
            .finally(function () {
                aturStatusMemuat(false);
            });
        });
    }