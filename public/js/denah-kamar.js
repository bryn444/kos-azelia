/**
 * NAMA FILE: public/js/denah-kamar.js (DITAMBAHKAN REVISI KAMAR 2)
 * FUNGSI: Menggambar denah SVG interaktif, panel detail kamar, slider foto manual, dan mode daftar.
 * HALAMAN: Panel Pengelola - Modul Kamar.
 * CARA MENGUBAH: Sesuaikan konstanta pada bagian "UBAH DI SINI" di bagian paling atas file.
 */

/* ===== UBAH DI SINI ===== */
const DENAH_UKURAN_KODE_KAMAR = 22;     // Ukuran font kode kamar di SVG (satuan SVG)
const DENAH_UKURAN_STATUS_KAMAR = 12.5; // Ukuran font teks status di SVG (satuan SVG)
const DENAH_UKURAN_LABEL_AREA = 13.5;   // Ukuran font label area/ruangan di SVG (satuan SVG)
const DENAH_LEBAR_MINIMAL = 340;        // Lebar minimal denah (px)
const DENAH_TITIK_PINDAH_HP = 860;      // Batas lebar layar (px) tata letak bertumpuk HP
/* ===== AKHIR UBAH DI SINI ===== */

(function () {
  'use strict';

  const SVG_NS = 'http://www.w3.org/2000/svg';

  /**
   * Membuat elemen SVG dengan atribut dan anak opsional.
   * Alasan: Mempermudah pembuatan elemen SVG secara aman tanpa string HTML.
   */
  function buatElemenSvg(tag, atribut, induk) {
    const el = document.createElementNS(SVG_NS, tag);
    if (atribut) {
      Object.keys(atribut).forEach(function (kunci) {
        el.setAttribute(kunci, String(atribut[kunci]));
      });
    }
    if (induk) {
      induk.appendChild(el);
    }
    return el;
  }

  /**
   * Membuat elemen teks SVG dengan isi aman lewat textContent.
   * Alasan: Menghindari penyisipan teks mentah dan menjaga aksesibilitas teks SVG.
   */
  function buatTeksSvg(induk, x, y, isi, kelasCss, ekstra) {
    const t = buatElemenSvg('text', Object.assign({ x: x, y: y, class: kelasCss || '' }, ekstra || {}), induk);
    t.textContent = isi;
    return t;
  }

  /**
   * Memformat angka menjadi format Rupiah Indonesia.
   * Alasan: Menampilkan tarif kamar dengan format yang mudah dibaca pengelola.
   */
  function formatRupiah(nilai) {
    const angka = parseInt(nilai, 10);
    if (isNaN(angka)) {
      return 'Rp 0';
    }
    return 'Rp ' + angka.toLocaleString('id-ID');
  }

  /**
   * Mengembalikan label status kamar dalam Bahasa Indonesia.
   * Alasan: Menyamakan teks lencana status pada denah, panel detail, dan daftar.
   */
  function labelStatus(status) {
    if (status === 'terisi') return 'Terisi';
    if (status === 'booking') return 'Dibooking';
    return 'Kosong';
  }

  /**
   * Menggambar kotak tangga beserta anak tangganya di dalam SVG.
   * Alasan: Menampilkan elemen tangga sesuai koordinat pada config/denah.php.
   */
  function gambarTangga(svg, tangga) {
    buatElemenSvg('rect', {
      x: tangga.x,
      y: tangga.y,
      width: tangga.w,
      height: tangga.h,
      class: 'denah-stair-box',
    }, svg);

    if (tangga.dir === 'v') {
      for (let yy = tangga.y + 10; yy < tangga.y + tangga.h; yy += 10) {
        buatElemenSvg('line', {
          x1: tangga.x,
          x2: tangga.x + tangga.w,
          y1: yy,
          y2: yy,
          class: 'denah-stair-line',
        }, svg);
      }
    } else {
      for (let xx = tangga.x + 12; xx < tangga.x + tangga.w; xx += 12) {
        buatElemenSvg('line', {
          x1: xx,
          x2: xx,
          y1: tangga.y,
          y2: tangga.y + tangga.h,
          class: 'denah-stair-line',
        }, svg);
      }
    }

    if (tangga.label) {
      buatTeksSvg(svg, tangga.lx, tangga.ly, tangga.label, 'denah-area-label', {
        'text-anchor': 'middle',
      });
    }
  }

  /**
   * Menggambar panah SVG kecil di dekat label Gerbang.
   * Alasan: Menggantikan karakter panah teks dengan vektor SVG yang konsisten.
   */
  function gambarPanahGerbang(svg, x, y) {
    const g = buatElemenSvg('g', { transform: 'translate(' + (x + 46) + ',' + (y - 10) + ')' }, svg);
    buatElemenSvg('line', {
      x1: 0,
      y1: -6,
      x2: 0,
      y2: 8,
      class: 'denah-door-leaf',
    }, g);
    buatElemenSvg('polyline', {
      points: '-5,3 0,8 5,3',
      class: 'denah-door-leaf',
    }, g);
  }

  document.addEventListener('DOMContentLoaded', function () {
    const skripData = document.getElementById('data-denah');
    const wadahDenah = document.getElementById('denahApp');
    if (!skripData || !wadahDenah) {
      return;
    }

    let payload;
    try {
      payload = JSON.parse(skripData.textContent || '{}');
    } catch (err) {
      return;
    }

    const semuaKamar = Array.isArray(payload.kamars) ? payload.kamars : [];
    const layoutConfig = payload.layout || {};
    const lantaiConfig = payload.lantai || {};
    const viewBoxUtama = payload.viewbox || '0 0 560 670';
    const pilihAwalId = payload.pilihId ? String(payload.pilihId) : null;
    const modeHalaman = wadahDenah.getAttribute('data-mode') || 'pengelola';

    const kamarTerpetakan = semuaKamar.filter(function (k) {
      return k.slot && (k.lantai === 1 || k.lantai === 2);
    });
    const kamarBelumDipetakan = semuaKamar.filter(function (k) {
      return !k.slot || !(k.lantai === 1 || k.lantai === 2);
    });

    let lantaiAktif = 1;
    let kamarTerpilih = null;
    let indeksFotoAktif = 0;

    // Tentukan pilihan awal dari hash URL (#K-9) atau parameter ?pilih=ID
    function tentukanPilihanAwal() {
      const hashPolos = window.location.hash ? window.location.hash.replace(/^#/, '').trim() : '';
      if (hashPolos) {
        const cocokSlot = kamarTerpetakan.find(function (k) {
          return String(k.slot).toLowerCase() === hashPolos.toLowerCase();
        });
        if (cocokSlot) {
          lantaiAktif = cocokSlot.lantai;
          kamarTerpilih = cocokSlot;
          return;
        }
      }

      if (pilihAwalId) {
        const cocokId = semuaKamar.find(function (k) {
          return String(k.id) === pilihAwalId;
        });
        if (cocokId) {
          if (cocokId.slot && (cocokId.lantai === 1 || cocokId.lantai === 2)) {
            lantaiAktif = cocokId.lantai;
          }
          kamarTerpilih = cocokId;
          return;
        }
      }

      const kamarLantai1 = kamarTerpetakan.filter(function (k) {
        return k.lantai === 1;
      });
      kamarTerpilih = kamarLantai1.find(function (k) {
        return k.status === 'kosong';
      }) || kamarLantai1[0] || semuaKamar[0] || null;
    }

    /**
     * Memperbarui hash URL polos (#K-9) saat kamar terpilih berganti.
     * Alasan: Memudahkan navigasi dan penandaan posisi kamar yang sedang dilihat.
     */
    function perbaruiHashUrl(kamar) {
      if (kamar && kamar.slot) {
        window.location.hash = '#' + kamar.slot;
      }
    }

    /**
     * Memperbarui ringkasan jumlah kamar kosong & dibooking di bagian atas.
     * Alasan: Memberikan gambaran cepat ketersediaan kamar kepada pengelola.
     */
    function perbaruiRingkasan() {
      const elRingkasan = document.getElementById('denahSummary');
      if (elRingkasan) {
        const total = semuaKamar.length;
        const kosong = semuaKamar.filter(function (k) {
          return k.status === 'kosong';
        }).length;
        const booking = semuaKamar.filter(function (k) {
          return k.status === 'booking';
        }).length;
        elRingkasan.textContent = kosong + ' dari ' + total + ' kamar kosong · ' + booking + ' dibooking';
      }

      [1, 2].forEach(function (noLantai) {
        const elBadge = document.getElementById('denahBadgeLantai' + noLantai);
        if (elBadge) {
          const kosongLantai = kamarTerpetakan.filter(function (k) {
            return k.lantai === noLantai && k.status === 'kosong';
          }).length;
          elBadge.textContent = kosongLantai + ' kosong';
        }
      });
    }

    /**
     * Menggambar ulang SVG denah untuk lantai yang sedang aktif.
     * Alasan: Menampilkan posisi kamar, pintu, arsiran terisi, ikon booking/unggulan, dan label area.
     */
    function gambarDenah() {
      const host = document.getElementById('denahSvgHost');
      const judulLantai = document.getElementById('denahFloorTitle');
      if (!host) return;

      host.innerHTML = '';
      host.style.minWidth = DENAH_LEBAR_MINIMAL + 'px';

      const dataLantai = layoutConfig[lantaiAktif] || { rooms: {}, areas: [], stairs: [], labels: [], outer: '' };
      const kamarDiLantai = kamarTerpetakan.filter(function (k) {
        return k.lantai === lantaiAktif;
      });

      if (judulLantai) {
        const namaLantai = (lantaiConfig[lantaiAktif] && lantaiConfig[lantaiAktif].nama)
          ? lantaiConfig[lantaiAktif].nama
          : ('Lantai ' + lantaiAktif);
        const kosongLantai = kamarDiLantai.filter(function (k) {
          return k.status === 'kosong';
        }).length;
        judulLantai.textContent = namaLantai + ' · ' + kamarDiLantai.length + ' kamar · ' + kosongLantai + ' kosong';
      }

      const svg = buatElemenSvg('svg', {
        viewBox: viewBoxUtama,
        role: 'group',
        'aria-label': 'Denah Lantai ' + lantaiAktif,
      }, host);
      svg.style.minWidth = DENAH_LEBAR_MINIMAL + 'px';

      // Pola arsiran garis diagonal untuk kamar berstatus terisi
      const defs = buatElemenSvg('defs', {}, svg);
      const pattern = buatElemenSvg('pattern', {
        id: 'denahHatchTerisi',
        width: 8,
        height: 8,
        patternUnits: 'userSpaceOnUse',
        patternTransform: 'rotate(45)',
      }, defs);
      buatElemenSvg('line', { x1: 0, y1: 0, x2: 0, y2: 8 }, pattern);

      // Gambar area bersama (Parkir, Dapur bersama, Ruang tamu, Teras)
      (dataLantai.areas || []).forEach(function (area) {
        const kelasArea = 'denah-area-box' + (area.open ? ' is-open' : '');
        buatElemenSvg('rect', {
          x: area.x,
          y: area.y,
          width: area.w,
          height: area.h,
          class: kelasArea,
        }, svg);

        if (Array.isArray(area.gap) && area.gap.length === 2) {
          buatElemenSvg('line', {
            x1: area.gap[0],
            x2: area.gap[1],
            y1: area.y,
            y2: area.y,
            class: 'denah-door-gap',
          }, svg);
        }

        const barisLabel = Array.isArray(area.label) ? area.label : [String(area.label || '')];
        barisLabel.forEach(function (teksBaris, idx) {
          const offsetY = area.y + area.h / 2 + (idx - (barisLabel.length - 1) / 2) * 18 + 4;
          const t = buatTeksSvg(svg, area.x + area.w / 2, offsetY, teksBaris, 'denah-area-label', {
            'text-anchor': 'middle',
          });
          t.style.fontSize = DENAH_UKURAN_LABEL_AREA + 'px';
        });
      });

      // Gambar tangga
      (dataLantai.stairs || []).forEach(function (tangga) {
        gambarTangga(svg, tangga);
      });

      // Gambar label arah & ruangan
      (dataLantai.labels || []).forEach(function (lbl) {
        const ekstra = { 'text-anchor': lbl.anchor || 'middle' };
        if (lbl.rotate) {
          ekstra.transform = 'rotate(-90 ' + lbl.x + ' ' + lbl.y + ')';
        }
        const tUtama = buatTeksSvg(svg, lbl.x, lbl.y, lbl.text || '', 'denah-area-label', ekstra);
        tUtama.style.fontSize = DENAH_UKURAN_LABEL_AREA + 'px';

        if (lbl.t2) {
          const tKedua = buatTeksSvg(svg, lbl.x, lbl.y + 17, lbl.t2, 'denah-area-label', ekstra);
          tKedua.style.fontSize = DENAH_UKURAN_LABEL_AREA + 'px';
        }
        if (lbl.arrow) {
          gambarPanahGerbang(svg, lbl.x, lbl.y);
        }
      });

      // Gambar kotak kamar pada slot yang ditempati
      const roomsMap = dataLantai.rooms || {};
      kamarDiLantai.forEach(function (kamar) {
        const koordinat = roomsMap[kamar.slot];
        if (!koordinat || koordinat.length < 4) {
          return;
        }

        const x = koordinat[0];
        const y = koordinat[1];
        const w = koordinat[2];
        const h = koordinat[3];
        const sisiPintu = koordinat[4] || 'left';

        const isTerpilih = kamarTerpilih && String(kamarTerpilih.id) === String(kamar.id);
        const kelasGrup = 'denah-room-group status-' + kamar.status + (isTerpilih ? ' is-selected' : '');

        const g = buatElemenSvg('g', {
          class: kelasGrup,
          tabindex: '0',
          role: 'button',
          'data-kamar-id': kamar.id,
          'data-slot': kamar.slot,
          'aria-label': 'Kamar ' + kamar.slot + ', ' + labelStatus(kamar.status) + ', ' + formatRupiah(kamar.tarif) + ' per bulan',
        }, svg);

        buatElemenSvg('rect', { x: x, y: y, width: w, height: h, class: 'denah-room-fill' }, g);

        if (kamar.status === 'terisi') {
          buatElemenSvg('rect', { x: x, y: y, width: w, height: h, class: 'denah-room-hatch' }, g);
        }

        buatElemenSvg('rect', { x: x, y: y, width: w, height: h, class: 'denah-wall' }, g);

        // Gambar pintu kamar menghadap lorong/ruang tamu
        const wx = sisiPintu === 'right' ? x + w : x;
        const arahPintu = sisiPintu === 'right' ? -1 : 1;
        const yPintu1 = y + 10;
        const yPintu2 = y + 34;
        buatElemenSvg('line', { x1: wx, y1: yPintu1, x2: wx, y2: yPintu2, class: 'denah-door-gap' }, g);
        buatElemenSvg('line', { x1: wx, y1: yPintu1, x2: wx + arahPintu * 22, y2: yPintu1, class: 'denah-door-leaf' }, g);
        buatElemenSvg('path', {
          d: 'M' + (wx + arahPintu * 22) + ' ' + yPintu1 + ' A22 22 0 0 ' + (sisiPintu === 'right' ? 0 : 1) + ' ' + wx + ' ' + yPintu2,
          class: 'denah-door-arc',
        }, g);

        const tx = sisiPintu === 'left' ? x + 34 : x + 14;
        const tKode = buatTeksSvg(g, tx, y + h / 2, kamar.slot, 'denah-room-code');
        tKode.style.fontSize = DENAH_UKURAN_KODE_KAMAR + 'px';

        // Ikon jam kecil bila status booking
        let geserXStatus = tx;
        if (kamar.status === 'booking') {
          const cx = tx + 7;
          const cy = y + h / 2 + 17;
          buatElemenSvg('circle', { cx: cx, cy: cy, r: 6, class: 'denah-room-clock' }, g);
          buatElemenSvg('polyline', { points: cx + ',' + (cy - 3) + ' ' + cx + ',' + cy + ' ' + (cx + 3) + ',' + cy, class: 'denah-room-clock' }, g);
          geserXStatus = tx + 17;
        }

        const tStatus = buatTeksSvg(g, geserXStatus, y + h / 2 + 21, labelStatus(kamar.status), 'denah-room-status');
        tStatus.style.fontSize = DENAH_UKURAN_STATUS_KAMAR + 'px';

        // Ikon bintang bila kamar unggulan
        if (kamar.unggulan) {
          const tBintang = buatTeksSvg(g, x + w - 24, y + 22, '★', 'denah-room-star');
          tBintang.setAttribute('aria-hidden', 'true');
        }

        // Bingkai penanda kamar terpilih
        buatElemenSvg('rect', {
          x: x + 2,
          y: y + 2,
          width: w - 4,
          height: h - 4,
          rx: 2,
          class: 'denah-room-sel',
        }, g);

        g.addEventListener('click', function () {
          pilihKamar(kamar, true);
        });
        g.addEventListener('keydown', function (ev) {
          if (ev.key === 'Enter' || ev.key === ' ') {
            ev.preventDefault();
            pilihKamar(kamar, true);
          }
        });
      });

      if (dataLantai.outer) {
        buatElemenSvg('path', { d: dataLantai.outer, class: 'denah-outer' }, svg);
      }
    }

    /**
     * Merender slider foto manual di panel detail kamar terpilih.
     * Alasan: Memungkinkan pengelola menelusuri foto kamar tanpa gerak otomatis dan memakai textContent/createElement.
     */
    function renderSliderFoto(panel, kamar) {
      const daftarFoto = Array.isArray(kamar.foto) && kamar.foto.length > 0 ? kamar.foto : [];
      if (indeksFotoAktif >= daftarFoto.length) {
        indeksFotoAktif = 0;
      }

      const kotakSlider = document.createElement('div');
      kotakSlider.className = 'denah-slider-box';

      const img = document.createElement('img');
      img.className = 'denah-slider-img';
      img.alt = 'Foto Kamar ' + (kamar.slot || kamar.nomor);
      img.src = daftarFoto.length > 0 ? daftarFoto[indeksFotoAktif] : '/img/kamar-placeholder.svg';
      kotakSlider.appendChild(img);

      if (daftarFoto.length > 1) {
        const barisKontrol = document.createElement('div');
        barisKontrol.className = 'denah-slider-controls';

        const btnKiri = document.createElement('button');
        btnKiri.type = 'button';
        btnKiri.className = 'denah-slider-btn';
        btnKiri.setAttribute('aria-label', 'Foto sebelumnya');
        btnKiri.textContent = '‹';
        btnKiri.addEventListener('click', function () {
          indeksFotoAktif = (indeksFotoAktif - 1 + daftarFoto.length) % daftarFoto.length;
          renderPanelDetail();
        });

        const penghitung = document.createElement('span');
        penghitung.className = 'denah-slider-counter';
        const noSekarang = String(indeksFotoAktif + 1).padStart(2, '0');
        const totalFoto = String(daftarFoto.length).padStart(2, '0');
        penghitung.textContent = noSekarang + ' / ' + totalFoto;

        const btnKanan = document.createElement('button');
        btnKanan.type = 'button';
        btnKanan.className = 'denah-slider-btn';
        btnKanan.setAttribute('aria-label', 'Foto berikutnya');
        btnKanan.textContent = '›';
        btnKanan.addEventListener('click', function () {
          indeksFotoAktif = (indeksFotoAktif + 1) % daftarFoto.length;
          renderPanelDetail();
        });

        barisKontrol.appendChild(btnKiri);
        barisKontrol.appendChild(penghitung);
        barisKontrol.appendChild(btnKanan);
        kotakSlider.appendChild(barisKontrol);

        const barisTitik = document.createElement('div');
        barisTitik.className = 'denah-slider-dots';
        daftarFoto.forEach(function (_urlFoto, idx) {
          const titik = document.createElement('button');
          titik.type = 'button';
          titik.className = 'denah-dot-btn' + (idx === indeksFotoAktif ? ' is-active' : '');
          titik.setAttribute('aria-label', 'Tampilkan foto ke-' + (idx + 1));
          titik.addEventListener('click', function () {
            indeksFotoAktif = idx;
            renderPanelDetail();
          });
          barisTitik.appendChild(titik);
        });
        kotakSlider.appendChild(barisTitik);
      }

      panel.appendChild(kotakSlider);
    }

    /**
     * Merender panel informasi lengkap untuk kamar yang sedang dipilih.
     * Alasan: Menampilkan status, tarif, penghuni/booking, fasilitas, dan tombol edit tanpa innerHTML untuk data.
     */
    function renderPanelDetail() {
      const panel = document.getElementById('denahDetailPanel');
      if (!panel) return;

      panel.innerHTML = '';

      if (!kamarTerpilih) {
        const kosongMsg = document.createElement('p');
        kosongMsg.textContent = 'Pilih salah satu kamar pada denah untuk melihat detailnya.';
        panel.appendChild(kosongMsg);
        return;
      }

      const kamar = kamarTerpilih;
      const infoLantai = lantaiConfig[kamar.lantai] || {};

      renderSliderFoto(panel, kamar);

      // Baris atas: label lantai + judul kamar + lencana status
      const topRow = document.createElement('div');
      topRow.className = 'denah-panel-top';

      const kiriTop = document.createElement('div');
      const labelLantai = document.createElement('div');
      labelLantai.className = 'denah-panel-floor';
      labelLantai.textContent = kamar.lantai ? ('Lantai ' + kamar.lantai) : 'Belum ditempatkan di denah';

      const judulKamar = document.createElement('h3');
      judulKamar.className = 'denah-panel-title';
      judulKamar.textContent = kamar.slot ? ('Kamar ' + kamar.slot) : ('Kamar ' + kamar.nomor);

      kiriTop.appendChild(labelLantai);
      kiriTop.appendChild(judulKamar);

      const pillStatus = document.createElement('span');
      pillStatus.className = 'denah-status-pill status-' + kamar.status;
      pillStatus.textContent = labelStatus(kamar.status);

      topRow.appendChild(kiriTop);
      topRow.appendChild(pillStatus);
      panel.appendChild(topRow);

      // Lencana unggulan bila aktif
      if (kamar.unggulan) {
        const badgeUnggulan = document.createElement('div');
        badgeUnggulan.className = 'denah-unggulan-badge';
        badgeUnggulan.textContent = '★ Unggulan';
        panel.appendChild(badgeUnggulan);
      }

      // Harga per bulan
      const hargaBox = document.createElement('div');
      hargaBox.className = 'denah-price-row';
      hargaBox.textContent = formatRupiah(kamar.tarif) + ' ';
      const kecilBln = document.createElement('small');
      kecilBln.textContent = '/ bulan';
      hargaBox.appendChild(kecilBln);
      panel.appendChild(hargaBox);

      // Informasi penghuni aktif bila terisi
      if (kamar.status === 'terisi' && kamar.penghuni) {
        const infoPenghuni = document.createElement('div');
        infoPenghuni.className = 'denah-info-item';
        const lblP = document.createElement('span');
        lblP.className = 'denah-info-label';
        lblP.textContent = 'Penghuni';
        const valP = document.createElement('span');
        valP.className = 'denah-info-val';
        valP.textContent = 'Penghuni: ' + kamar.penghuni;
        infoPenghuni.appendChild(lblP);
        infoPenghuni.appendChild(valP);
        panel.appendChild(infoPenghuni);
      }

      // Informasi booking bila sedang dibooking
      if (kamar.status === 'booking') {
        const kotakBooking = document.createElement('div');
        kotakBooking.className = 'denah-booking-box';

        const teksSampai = document.createElement('div');
        teksSampai.style.fontWeight = '700';
        teksSampai.textContent = 'Dibooking sampai ' + (kamar.booking_sampai || '-');
        kotakBooking.appendChild(teksSampai);

        if (kamar.booking_catatan) {
          const teksCatatan = document.createElement('div');
          teksCatatan.textContent = kamar.booking_catatan;
          kotakBooking.appendChild(teksCatatan);
        }

        panel.appendChild(kotakBooking);
      }

      // Kotak peringatan kuning bila booking sudah kedaluwarsa
      if (kamar.booking_kedaluwarsa) {
        const alertKedaluwarsa = document.createElement('div');
        alertKedaluwarsa.className = 'denah-expired-alert';
        alertKedaluwarsa.textContent = 'Booking sudah lewat tanggal. Perbarui atau matikan lewat Edit Info Kamar.';
        panel.appendChild(alertKedaluwarsa);
      }

      // Daftar rincian lantai & ukuran
      const dl = document.createElement('div');
      dl.className = 'denah-info-list';

      if (infoLantai.termasuk) {
        const itemTermasuk = document.createElement('div');
        itemTermasuk.className = 'denah-info-item';
        const dtTermasuk = document.createElement('span');
        dtTermasuk.className = 'denah-info-label';
        dtTermasuk.textContent = 'Sudah termasuk';
        const ddTermasuk = document.createElement('span');
        ddTermasuk.className = 'denah-info-val';
        ddTermasuk.textContent = infoLantai.termasuk;
        itemTermasuk.appendChild(dtTermasuk);
        itemTermasuk.appendChild(ddTermasuk);
        dl.appendChild(itemTermasuk);
      }

      if (infoLantai.dekat) {
        const itemDekat = document.createElement('div');
        itemDekat.className = 'denah-info-item';
        const dtDekat = document.createElement('span');
        dtDekat.className = 'denah-info-label';
        dtDekat.textContent = 'Dekat dengan';
        const ddDekat = document.createElement('span');
        ddDekat.className = 'denah-info-val';
        ddDekat.textContent = infoLantai.dekat;
        itemDekat.appendChild(dtDekat);
        itemDekat.appendChild(ddDekat);
        dl.appendChild(itemDekat);
      }

      if (kamar.ukuran) {
        const itemUkuran = document.createElement('div');
        itemUkuran.className = 'denah-info-item';
        const dtUkuran = document.createElement('span');
        dtUkuran.className = 'denah-info-label';
        dtUkuran.textContent = 'Ukuran';
        const ddUkuran = document.createElement('span');
        ddUkuran.className = 'denah-info-val';
        ddUkuran.textContent = kamar.ukuran;
        itemUkuran.appendChild(dtUkuran);
        itemUkuran.appendChild(ddUkuran);
        dl.appendChild(itemUkuran);
      }

      panel.appendChild(dl);

      // Chip fasilitas kamar
      const daftarFasilitas = Array.isArray(kamar.fasilitas) ? kamar.fasilitas : [];
      if (daftarFasilitas.length > 0) {
        const blokFasilitas = document.createElement('div');
        const judulFasilitas = document.createElement('div');
        judulFasilitas.className = 'denah-info-label';
        judulFasilitas.style.marginBottom = '8px';
        judulFasilitas.textContent = 'Fasilitas kamar';

        const wadahChip = document.createElement('div');
        wadahChip.className = 'denah-chips';
        daftarFasilitas.forEach(function (namaFas) {
          const chip = document.createElement('span');
          chip.className = 'denah-chip';
          chip.textContent = namaFas;
          wadahChip.appendChild(chip);
        });

        blokFasilitas.appendChild(judulFasilitas);
        blokFasilitas.appendChild(wadahChip);
        panel.appendChild(blokFasilitas);
      }

      // Deskripsi kamar bila ada
      if (kamar.deskripsi) {
        const blokDeskripsi = document.createElement('div');
        blokDeskripsi.className = 'denah-info-item';
        const lblDesc = document.createElement('span');
        lblDesc.className = 'denah-info-label';
        lblDesc.textContent = 'Deskripsi';
        const valDesc = document.createElement('span');
        valDesc.className = 'denah-info-val';
        valDesc.textContent = kamar.deskripsi;
        blokDeskripsi.appendChild(lblDesc);
        blokDeskripsi.appendChild(valDesc);
        panel.appendChild(blokDeskripsi);
      }

      // Tombol utama Edit Info Kamar (hanya di mode pengelola)
      if (modeHalaman === 'pengelola' && kamar.edit_url) {
        const tombolEdit = document.createElement('a');
        tombolEdit.href = kamar.edit_url;
        tombolEdit.className = 'denah-action-btn';
        tombolEdit.textContent = 'Edit Info Kamar';
        panel.appendChild(tombolEdit);
      }
    }

    /**
     * Memilih kamar dan menggulir ke panel detail pada layar sempit bila diketuk pengguna.
     * Alasan: Memberikan umpan balik visual langsung baik di desktop maupun di HP.
     */
    function pilihKamar(kamar, dariPengguna) {
      kamarTerpilih = kamar;
      indeksFotoAktif = 0;

      document.querySelectorAll('.denah-room-group').forEach(function (grup) {
        grup.classList.toggle('is-selected', String(grup.getAttribute('data-kamar-id')) === String(kamar.id));
      });

      perbaruiHashUrl(kamar);
      renderPanelDetail();

      if (dariPengguna && window.innerWidth <= DENAH_TITIK_PINDAH_HP) {
        const panel = document.getElementById('denahDetailPanel');
        if (panel) {
          panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }
    }

    /**
     * Mengganti lantai aktif (1 atau 2) melalui tab lantai.
     * Alasan: Memperbarui denah SVG dan memilih kamar kosong pertama di lantai tersebut bila diperlukan.
     */
    function gantiLantai(noLantai) {
      lantaiAktif = noLantai;

      document.querySelectorAll('.denah-tab-btn').forEach(function (tab) {
        const isAktif = parseInt(tab.getAttribute('data-lantai'), 10) === noLantai;
        tab.setAttribute('aria-selected', isAktif ? 'true' : 'false');
      });

      const kamarDiLantai = kamarTerpetakan.filter(function (k) {
        return k.lantai === noLantai;
      });

      if (!kamarTerpilih || kamarTerpilih.lantai !== noLantai) {
        kamarTerpilih = kamarDiLantai.find(function (k) {
          return k.status === 'kosong';
        }) || kamarDiLantai[0] || kamarTerpilih;
        indeksFotoAktif = 0;
        if (kamarTerpilih) {
          perbaruiHashUrl(kamarTerpilih);
        }
      }

      gambarDenah();
      renderPanelDetail();
    }

    /**
     * Merender bagian kamar yang belum ditempatkan di denah.
     * Alasan: Memudahkan pengelola menempatkan kamar di luar slot K-1..K-15 ke denah.
     */
    function renderKamarBelumDitempatkan() {
      const seksi = document.getElementById('denahUnassignedSection');
      const grid = document.getElementById('denahUnassignedGrid');
      if (!seksi || !grid) return;

      if (kamarBelumDipetakan.length === 0) {
        seksi.hidden = true;
        return;
      }

      seksi.hidden = false;
      grid.innerHTML = '';

      kamarBelumDipetakan.forEach(function (kamar) {
        const kartu = document.createElement('div');
        kartu.className = 'denah-mini-card';

        const img = document.createElement('img');
        img.className = 'denah-mini-thumb';
        img.alt = 'Kamar ' + kamar.nomor;
        img.src = (Array.isArray(kamar.foto) && kamar.foto.length > 0)
          ? kamar.foto[0]
          : '/img/kamar-placeholder.svg';

        const judul = document.createElement('div');
        judul.style.fontWeight = '800';
        judul.style.fontSize = '18px';
        judul.textContent = 'Kamar ' + kamar.nomor;

        const tarif = document.createElement('div');
        tarif.style.fontWeight = '700';
        tarif.textContent = formatRupiah(kamar.tarif) + ' / bulan';

        const status = document.createElement('span');
        status.className = 'denah-status-pill status-' + kamar.status;
        status.style.width = 'fit-content';
        status.textContent = labelStatus(kamar.status);

        kartu.appendChild(img);
        kartu.appendChild(judul);
        kartu.appendChild(tarif);
        kartu.appendChild(status);

        if (kamar.edit_url) {
          const link = document.createElement('a');
          link.href = kamar.edit_url;
          link.className = 'denah-mini-btn';
          link.textContent = 'Tempatkan di Denah';
          kartu.appendChild(link);
        }

        grid.appendChild(kartu);
      });
    }

    /**
     * Merender seluruh kamar dalam mode tampilan Daftar.
     * Alasan: Memberikan opsi tampilan kartu daftar seperti semula bagi pengelola.
     */
    function renderTampilanDaftar() {
      const seksiDaftar = document.getElementById('denahListSection');
      const gridDaftar = document.getElementById('denahListGrid');
      if (!seksiDaftar || !gridDaftar) return;

      gridDaftar.innerHTML = '';

      semuaKamar.forEach(function (kamar) {
        const kartu = document.createElement('div');
        kartu.className = 'denah-mini-card';

        const img = document.createElement('img');
        img.className = 'denah-mini-thumb';
        img.alt = 'Kamar ' + kamar.nomor;
        img.src = (Array.isArray(kamar.foto) && kamar.foto.length > 0)
          ? kamar.foto[0]
          : '/img/kamar-placeholder.svg';

        const barisJudul = document.createElement('div');
        barisJudul.style.display = 'flex';
        barisJudul.style.justifyContent = 'space-between';
        barisJudul.style.alignItems = 'center';
        barisJudul.style.gap = '8px';

        const judul = document.createElement('h3');
        judul.style.margin = '0';
        judul.style.fontSize = '20px';
        judul.style.fontWeight = '800';
        judul.textContent = 'Kamar ' + kamar.nomor + (kamar.unggulan ? ' ★' : '');

        const pill = document.createElement('span');
        pill.className = 'denah-status-pill status-' + kamar.status;
        pill.textContent = labelStatus(kamar.status);

        barisJudul.appendChild(judul);
        barisJudul.appendChild(pill);

        const harga = document.createElement('div');
        harga.style.fontWeight = '700';
        harga.style.fontSize = '18px';
        harga.textContent = formatRupiah(kamar.tarif) + ' / bulan';

        kartu.appendChild(img);
        kartu.appendChild(barisJudul);
        kartu.appendChild(harga);

        if (kamar.status === 'terisi' && kamar.penghuni) {
          const p = document.createElement('div');
          p.textContent = 'Penghuni: ' + kamar.penghuni;
          kartu.appendChild(p);
        } else if (kamar.status === 'booking' && kamar.booking_sampai) {
          const b = document.createElement('div');
          b.textContent = 'Dibooking sampai ' + kamar.booking_sampai;
          kartu.appendChild(b);
        }

        if (kamar.edit_url) {
          const btnEdit = document.createElement('a');
          btnEdit.href = kamar.edit_url;
          btnEdit.className = 'denah-mini-btn';
          btnEdit.textContent = 'Ubah Data Kamar';
          kartu.appendChild(btnEdit);
        }

        gridDaftar.appendChild(kartu);
      });
    }

    /**
     * Mengatur perpindahan antara mode tampilan Denah dan Daftar.
     * Alasan: Memungkinkan pengelola beralih antara denah visual dan daftar kartu kapan saja.
     */
    function aturModeTampilan(mode) {
      const btnDenah = document.getElementById('denahModeBtnDenah');
      const btnDaftar = document.getElementById('denahModeBtnDaftar');
      const areaDenah = document.getElementById('denahInteractiveArea');
      const areaDaftar = document.getElementById('denahListSection');

      const isDaftar = mode === 'daftar';

      if (btnDenah) btnDenah.classList.toggle('is-active', !isDaftar);
      if (btnDaftar) btnDaftar.classList.toggle('is-active', isDaftar);
      if (areaDenah) areaDenah.hidden = isDaftar;
      if (areaDaftar) areaDaftar.hidden = !isDaftar;

      if (isDaftar) {
        renderTampilanDaftar();
      }
    }

    // Pasang event listener kontrol
    document.querySelectorAll('.denah-tab-btn').forEach(function (tab) {
      tab.addEventListener('click', function () {
        const targetLantai = parseInt(tab.getAttribute('data-lantai'), 10);
        if (targetLantai === 1 || targetLantai === 2) {
          gantiLantai(targetLantai);
        }
      });
    });

    const cekSorotKosong = document.getElementById('denahOnlyFree');
    if (cekSorotKosong) {
      cekSorotKosong.addEventListener('change', function () {
        const host = document.getElementById('denahSvgHost');
        if (host) {
          host.classList.toggle('is-dim-non-kosong', cekSorotKosong.checked);
        }
      });
    }

    const btnModeDenah = document.getElementById('denahModeBtnDenah');
    const btnModeDaftar = document.getElementById('denahModeBtnDaftar');
    if (btnModeDenah) {
      btnModeDenah.addEventListener('click', function () {
        aturModeTampilan('denah');
      });
    }
    if (btnModeDaftar) {
      btnModeDaftar.addEventListener('click', function () {
        aturModeTampilan('daftar');
      });
    }

    // Inisialisasi awal
    tentukanPilihanAwal();
    perbaruiRingkasan();
    gambarDenah();
    renderPanelDetail();
    renderKamarBelumDitempatkan();
    if (kamarTerpilih) {
      perbaruiHashUrl(kamarTerpilih);
    }
  });
})();