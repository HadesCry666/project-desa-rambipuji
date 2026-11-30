/**
 * keterangan_admin_surat.js
 * Logika form keterangan dinamis untuk 18 jenis surat dan peruntukan surat
 * di modal persetujuan Surat Masuk Admin Desa Rambipuji.
 */

(function ($) {
    'use strict';

    function getPeruntukanValue(id) {
        const select = $('.select-peruntukan-' + id);
        const selVal = select.val();
        const customVal = $('.input-peruntukan-custom-' + id).val();
        if (selVal === 'custom' || (!selVal && customVal && customVal.trim() !== '')) {
            return customVal && customVal.trim() !== '' ? customVal.trim() : '-';
        }
        return selVal && selVal.trim() !== '' ? selVal.trim() : '-';
    }

    function getWilayahValue(selectEl, inputEl) {
        const manual = inputEl.val() ? inputEl.val().trim() : '';
        if (manual !== '') {
            return manual;
        }
        const selectedVal = selectEl.val();
        if (selectedVal && selectedVal.trim() !== '') {
            return selectEl.find('option:selected').text().trim();
        }
        return '';
    }

    function getWilayahGroupText(group) {
        const desa = getWilayahValue($('.sel-dom-desa-' + group), $('.inp-dom-desa-' + group));
        const kecamatan = getWilayahValue($('.sel-dom-kecamatan-' + group), $('.inp-dom-kecamatan-' + group));
        const kota = getWilayahValue($('.sel-dom-kota-' + group), $('.inp-dom-kota-' + group));
        const propinsi = getWilayahValue($('.sel-dom-propinsi-' + group), $('.inp-dom-propinsi-' + group));

        const parts = [];
        if (desa) parts.push('Kelurahan/Desa ' + desa);
        if (kecamatan) parts.push('Kecamatan ' + kecamatan);
        if (kota) parts.push(kota);
        if (propinsi) parts.push('Provinsi ' + propinsi);
        return parts.join(', ');
    }

    function compileKeterangan(id, tipe) {
        const peruntukan = getPeruntukanValue(id);
        let htmlResult = '';

        if (tipe === 'kendaraan') {
            const val = function (field) {
                const el = $('input[data-field="' + field + '"].inp-kend-r2-' + id + ', input[data-field="' + field + '"].inp-kend-r4-' + id);
                return el.length ? el.val().trim() : '';
            };

            const p_r2 = $('.inp-kend-r2-' + id + '[data-field="pemilik_r2"]').val() || '-';
            const p_r4 = $('.inp-kend-r4-' + id + '[data-field="pemilik_r4"]').val() || '-';
            const n_r2 = $('.inp-kend-r2-' + id + '[data-field="nopol_r2"]').val() || '-';
            const n_r4 = $('.inp-kend-r4-' + id + '[data-field="nopol_r4"]').val() || '-';
            const m_r2 = $('.inp-kend-r2-' + id + '[data-field="merk_r2"]').val() || '-';
            const m_r4 = $('.inp-kend-r4-' + id + '[data-field="merk_r4"]').val() || '-';
            const t_r2 = $('.inp-kend-r2-' + id + '[data-field="type_r2"]').val() || '-';
            const t_r4 = $('.inp-kend-r4-' + id + '[data-field="type_r4"]').val() || '-';
            const th_r2 = $('.inp-kend-r2-' + id + '[data-field="tahun_r2"]').val() || '-';
            const th_r4 = $('.inp-kend-r4-' + id + '[data-field="tahun_r4"]').val() || '-';
            const w_r2 = $('.inp-kend-r2-' + id + '[data-field="warna_r2"]').val() || '-';
            const w_r4 = $('.inp-kend-r4-' + id + '[data-field="warna_r4"]').val() || '-';
            const pj_r2 = $('.inp-kend-r2-' + id + '[data-field="pajak_r2"]').val() || '-';
            const pj_r4 = $('.inp-kend-r4-' + id + '[data-field="pajak_r4"]').val() || '-';

            htmlResult = `<table class="table-keterangan">
  <thead>
    <tr>
      <th style="width: 35px; text-align: center;">No.</th>
      <th style="text-align: left;">Rincian</th>
      <th style="text-align: center; width: 35%;">Roda Dua</th>
      <th style="text-align: center; width: 35%;">Roda Empat</th>
    </tr>
  </thead>
  <tbody>
    <tr><td style="text-align: center;">1.</td><td>Nama Pemilik</td><td>${p_r2}</td><td>${p_r4}</td></tr>
    <tr><td style="text-align: center;">2.</td><td>Nopol</td><td>${n_r2}</td><td>${n_r4}</td></tr>
    <tr><td style="text-align: center;">3.</td><td>Merk</td><td>${m_r2}</td><td>${m_r4}</td></tr>
    <tr><td style="text-align: center;">4.</td><td>Type</td><td>${t_r2}</td><td>${t_r4}</td></tr>
    <tr><td style="text-align: center;">5.</td><td>Tahun</td><td>${th_r2}</td><td>${th_r4}</td></tr>
    <tr><td style="text-align: center;">6.</td><td>Warna</td><td>${w_r2}</td><td>${w_r4}</td></tr>
    <tr><td style="text-align: center;">7.</td><td>Besaran pajak</td><td>${pj_r2}</td><td>${pj_r4}</td></tr>
  </tbody>
</table>
<div class="peruntukan-box"><strong>Dibuat Untuk / Keperluan:</strong> ${peruntukan}</div>`;

        } else if (tipe === 'sku') {
            const nama = $('.inp-sku-nama-' + id).val() || '-';
            const bidang = $('.inp-sku-bidang-' + id).val() || '-';
            const lokasi = $('.inp-sku-lokasi-' + id).val() || '-';
            const tahun = $('.inp-sku-tahun-' + id).val() || '-';

            htmlResult = `<table class="table-rincian-polos">
  <tr><td style="width: 180px;">Nama Usaha</td><td style="width: 10px;">:</td><td><strong>${nama}</strong></td></tr>
  <tr><td>Bidang / Jenis Usaha</td><td>:</td><td>${bidang}</td></tr>
  <tr><td>Alamat / Lokasi Usaha</td><td>:</td><td>${lokasi}</td></tr>
  <tr><td>Mulai Berjalan Sejak</td><td>:</td><td>${tahun}</td></tr>
</table>
<div class="peruntukan-box"><strong>Dibuat Untuk / Keperluan:</strong> ${peruntukan}</div>`;

        } else if (tipe === 'penghasilan') {
            const nominal = $('.inp-gaji-nominal-' + id).val().trim() || '[nominal]';
            const terbilang = $('.inp-gaji-terbilang-' + id).val().trim() || '[terbilang]';

            htmlResult = `<p>Adalah benar penduduk desa rambipuji dan berdomisili pada alamat tersebut diatas. Bahwa berdasarkan pengakuan yang bersangkutan <strong>Memiliki Penghasilan Rata-rata Setiap Bulannya Sebesar Rp. ${nominal},- (${terbilang})</strong>.</p>
<div class="peruntukan-box"><strong>Dibuat Untuk:</strong> ${peruntukan}</div>`;

        } else if (tipe === 'skck') {
            const nomorrt = $('.inp-skck-nomorrt-' + id).val().trim() || '.........';
            const tglrt = $('.inp-skck-tglrt-' + id).val().trim() || '..............................';
            htmlResult = `<p>Berdasarkan surat pengantar RT dan RW Nomor ${nomorrt} Tanggal ${tglrt}<br>Adalah benar penduduk desa rambipuji dan yang bersangkutan <strong>Berkelakuan Baik</strong>.</p>
<div class="peruntukan-box"><strong>Dibuat Untuk:</strong> ${peruntukan}</div>`;

        } else if (tipe === 'kematian') {
            const almAlamat = $('.inp-mati-alamat-' + id).val().trim() || '-';
            const almRt = $('.inp-mati-rt-' + id).val().trim() || '-';
            const almRw = $('.inp-mati-rw-' + id).val().trim() || '-';
            const almWilayah = getWilayahGroupText('alm-' + id);
            const almTmpLahir = $('.inp-mati-tmp-lahir-' + id).val().trim() || '-';
            const almTglLahir = $('.inp-mati-tgl-lahir-' + id).val().trim() || '-';
            const tglMati = $('.inp-mati-tgl-kematian-' + id).val().trim() || '-';
            const umur = $('.inp-mati-umur-' + id).val().trim() || '-';
            const tempat = $('.inp-mati-tempat-' + id).val().trim() || '-';
            const sebab = $('.inp-mati-sebab-' + id).val().trim() || '-';

            const pelNama = $('.inp-mati-pel-nama-' + id).val().trim() || '-';
            const pelNik = $('.inp-mati-pel-nik-' + id).val().trim() || '-';
            const pelTmpLahir = $('.inp-mati-pel-tmp-lahir-' + id).val().trim() || '-';
            const pelTglLahir = $('.inp-mati-pel-tgl-lahir-' + id).val().trim() || '-';
            const pelAlamat = $('.inp-mati-pel-alamat-' + id).val().trim() || '-';
            const pelWilayah = getWilayahGroupText('pel-' + id);
            const pelHub = $('.inp-mati-pel-hubungan-' + id).val().trim() || '-';

            const alamatAlmFull = almWilayah ? `${almAlamat} (RT ${almRt} / RW ${almRw}), ${almWilayah}` : `${almAlamat} (RT ${almRt} / RW ${almRw})`;
            const alamatPelFull = pelWilayah ? `${pelAlamat}, ${pelWilayah}` : pelAlamat;

            htmlResult = `<p>Menerangkan bahwa yang bersangkutan telah meninggal dunia dengan rincian sebagai berikut:</p>
<table class="table-rincian-polos">
  <tr><td style="width: 190px;">Tempat / Tgl Lahir</td><td style="width: 10px;">:</td><td>${almTmpLahir}, ${almTglLahir}</td></tr>
  <tr><td>Alamat Terakhir</td><td>:</td><td>${alamatAlmFull}</td></tr>
  <tr><td>Tanggal Kematian</td><td>:</td><td><strong>${tglMati}</strong> (Umur: ${umur} Tahun)</td></tr>
  <tr><td>Tempat Kematian</td><td>:</td><td>${tempat}</td></tr>
  <tr><td>Sebab Kematian</td><td>:</td><td>${sebab}</td></tr>
</table>
<p style="margin-top: 8px; margin-bottom: 4px;"><strong>Data Pelapor:</strong></p>
<table class="table-rincian-polos">
  <tr><td style="width: 190px;">Nama Pelapor</td><td style="width: 10px;">:</td><td><strong>${pelNama}</strong></td></tr>
  <tr><td>NIK Pelapor</td><td>:</td><td>${pelNik}</td></tr>
  <tr><td>Tempat / Tgl Lahir</td><td>:</td><td>${pelTmpLahir}, ${pelTglLahir}</td></tr>
  <tr><td>Alamat Pelapor</td><td>:</td><td>${alamatPelFull}</td></tr>
  <tr><td>Hubungan Kerabat</td><td>:</td><td>${pelHub}</td></tr>
</table>
<div class="peruntukan-box"><strong>Dibuat Untuk / Keperluan:</strong> ${peruntukan}</div>`;

        } else if (tipe === 'beda_identitas') {
            const nomorrt = $('.inp-beda-nomorrt-' + id).val().trim() || '.........';
            const tglrt = $('.inp-beda-tglrt-' + id).val().trim() || '..............................';

            const jknNo = $('.inp-beda-jkn-no-' + id).val().trim() || '.............................';
            const jknNama = $('.inp-beda-jkn-nama-' + id).val().trim() || '.............................';
            const jknTtl = $('.inp-beda-jkn-ttl-' + id).val().trim() || '.............................';

            const penNo = $('.inp-beda-pen-no-' + id).val().trim() || '.............................';
            const penNama = $('.inp-beda-pen-nama-' + id).val().trim() || '.............................';
            const penTtl = $('.inp-beda-pen-ttl-' + id).val().trim() || '.............................';

            const lainNo = $('.inp-beda-lain-no-' + id).val().trim() || '.............................';
            const lainNama = $('.inp-beda-lain-nama-' + id).val().trim() || '.............................';
            const lainTtl = $('.inp-beda-lain-ttl-' + id).val().trim() || '.............................';

            htmlResult = `<p>Berdasarkan surat pengantar RT dan RW Nomor ${nomorrt} Tanggal ${tglrt}<br>Menerangkan dengan sebenarnya bahwa data tersebut dibawah ini :</p>
<p style="margin-bottom: 2px;">2. Kartu Jaminan Kesehatan Nasional</p>
<table class="table-rincian-polos" style="margin-bottom: 8px;">
  <tr><td style="width: 220px; padding-left: 15px;">Nomor</td><td style="width: 10px;">:</td><td>${jknNo}</td></tr>
  <tr><td style="padding-left: 15px;">Nama</td><td>:</td><td>${jknNama}</td></tr>
  <tr><td style="padding-left: 15px;">Tempat dan Tanggal Lahir</td><td>:</td><td>${jknTtl}</td></tr>
</table>
<p style="margin-bottom: 2px;">3. Kartu Pensiunan</p>
<table class="table-rincian-polos" style="margin-bottom: 8px;">
  <tr><td style="width: 220px; padding-left: 15px;">Nomor</td><td style="width: 10px;">:</td><td>${penNo}</td></tr>
  <tr><td style="padding-left: 15px;">Nama</td><td>:</td><td>${penNama}</td></tr>
  <tr><td style="padding-left: 15px;">Tempat dan Tanggal Lahir</td><td>:</td><td>${penTtl}</td></tr>
</table>
<p style="margin-bottom: 2px;">4. Kartu Lainnya Askes, BPJS dan sebagainya</p>
<table class="table-rincian-polos" style="margin-bottom: 8px;">
  <tr><td style="width: 220px; padding-left: 15px;">Nomor</td><td style="width: 10px;">:</td><td>${lainNo}</td></tr>
  <tr><td style="padding-left: 15px;">Nama</td><td>:</td><td>${lainNama}</td></tr>
  <tr><td style="padding-left: 15px;">Tempat dan Tanggal Lahir</td><td>:</td><td>${lainTtl}</td></tr>
</table>
<p>Adalah benar <strong>1 (satu) orang yang sama</strong>.</p>
<div class="peruntukan-box"><strong>Dibuat Untuk:</strong> ${peruntukan}</div>`;

        } else if (['belum_menikah', 'domisili_tempat_tinggal', 'janda_duda', 'kenal_lahir', 'tanah', 'umum'].includes(tipe)) {
            const teksRaw = $('.inp-dom-teks-' + id).val() || '';
            const teksHtml = teksRaw.trim().replace(/\r?\n/g, '<br>');
            const wilayahText = getWilayahGroupText('dom-' + id);

            const wilayahHtml = wilayahText !== ''
                ? `<p style="margin-top: 4px;">Wilayah Domisili: <strong>${wilayahText}</strong></p>`
                : '';

            htmlResult = `<p>${teksHtml}</p>${wilayahHtml}<div class="peruntukan-box"><strong>Dibuat Untuk:</strong> ${peruntukan}</div>`;

        } else if (tipe === 'domisili_lembaga') {
            const nomorrt = $('.inp-lem-nomorrt-' + id).val().trim() || '.........';
            const tglrt = $('.inp-lem-tglrt-' + id).val().trim() || '..............................';
            const nama = $('.inp-lem-nama-' + id).val() || '-';
            const bidang = $('.inp-lem-bidang-' + id).val() || '-';
            const alamat = $('.inp-lem-alamat-' + id).val() || '-';
            const pimpinan = $('.inp-lem-pimpinan-' + id).val() || '-';

            htmlResult = `<p>Berdasarkan surat pengantar RT dan RW Nomor ${nomorrt} Tanggal ${tglrt}<br>Menerangkan bahwa :</p>
<table class="table-rincian-polos">
  <tr><td style="width: 190px;">Nama Lembaga / Organisasi</td><td style="width: 10px;">:</td><td><strong>${nama}</strong></td></tr>
  <tr><td>Bidang / Jenis Kegiatan</td><td>:</td><td>${bidang}</td></tr>
  <tr><td>Alamat Sekretariat</td><td>:</td><td>${alamat}</td></tr>
  <tr><td>Pimpinan / Ketua</td><td>:</td><td>${pimpinan}</td></tr>
</table>
<div class="peruntukan-box"><strong>Dibuat Untuk:</strong> ${peruntukan}</div>`;

        } else if (tipe === 'pindah') {
            const tujuan = $('.inp-pindah-tujuan-' + id).val() || '-';
            const jumlah = $('.inp-pindah-jumlah-' + id).val() || '-';
            const alasan = $('.inp-pindah-alasan-' + id).val() || '-';

            htmlResult = `<table class="table-rincian-polos">
  <tr><td style="width: 190px;">Alamat Tujuan Pindah</td><td style="width: 10px;">:</td><td><strong>${tujuan}</strong></td></tr>
  <tr><td>Jumlah Anggota yang Pindah</td><td>:</td><td>${jumlah}</td></tr>
  <tr><td>Alasan Pindah</td><td>:</td><td>${alasan}</td></tr>
</table>
<div class="peruntukan-box"><strong>Dibuat Untuk / Keperluan:</strong> ${peruntukan}</div>`;

        } else if (tipe === 'tidak_memiliki_rumah') {
            const nomorrtTmr = $('.inp-tmr-nomorrt-' + id).val().trim() || '.........';
            const tglrtTmr = $('.inp-tmr-tglrt-' + id).val().trim() || '..............................';
            htmlResult = `<p>berdasarkan surat pengantar RT dan RW Nomor ${nomorrtTmr} Tanggal ${tglrtTmr} Adalah benar penduduk desa rambipuji dan berdomisili pada alamat tersebut diatas. Bahwa sampai dengan sekarang <strong>Belum Memiliki Rumah atau Tempat Tinggal Sendiri</strong>.</p>
<div class="peruntukan-box"><strong>Dibuat Untuk:</strong> ${peruntukan}</div>`;

        } else if (tipe === 'organisasi_terlarang') {
            const nomorrt = $('.inp-ot-nomorrt-' + id).val().trim() || '.........';
            const tglrt = $('.inp-ot-tglrt-' + id).val().trim() || '..............................';
            htmlResult = `<p>Berdasarkan surat pengantar RT dan RW Nomor ${nomorrt} Tanggal ${tglrt}<br>Adalah benar penduduk desa rambipuji dan berdomisili pada alamat tersebut diatas.<br>Bahwa semasa hidupnya yang bersangkutan <strong>Tidak Pernah Terlibat Dalam Kegiatan Organisasi Terlarang (OT)</strong>.</p>
<div class="peruntukan-box"><strong>Dibuat Untuk:</strong> ${peruntukan}</div>`;

        } else if (tipe === 'miskin') {
            const indiLabels = [
                ['Luas lantai rumah', '<40M2'],
                ['Dinding rumah', 'Bambu / tembok tanpa plester'],
                ['Jenis lantai rumah', 'Tanah / plester semen'],
                ['Penerangan rumah', 'Lampu teplok / listrik saluran'],
                ['Sumber air bersih', 'Sungai / sumber / sumur'],
                ['Tabungan/simpanan', 'Nilainya < Rp. 1.000.000,-'],
                ['Pekerjaan', 'Tidak bekerja / tenaga kasar'],
                ['Jamban keluarga', 'Tidak punya jamban'],
            ];
            let rows = '';
            indiLabels.forEach(function(item, idx) {
                const isYa = $('.chk-miskin-ya-' + id + '[data-idx="' + idx + '"]').is(':checked');
                rows += '<tr>' +
                    '<td style="text-align:center">' + (idx + 1) + '</td>' +
                    '<td>' + item[0] + '</td>' +
                    '<td style="text-align:center">' + item[1] + '</td>' +
                    '<td style="text-align:center">' + (isYa ? '(v)' : '') + '</td>' +
                    '<td style="text-align:center">' + (!isYa ? '(v)' : '') + '</td>' +
                    '</tr>';
            });
            const catatan = $('.inp-miskin-catatan-' + id).val().trim() || 'Yang bersangkutan tinggal dirumah orang tua.';
            htmlResult = `<p>Benar-benar sebagai keluarga miskin, berdasarkan penilaian sesuai indikator/kriteria keluarga miskin dibawah ini :</p>
<table class="table-keterangan">
  <thead><tr><th style="width:35px;text-align:center">NO</th><th>INDIKATOR</th><th style="text-align:center">KRITERIA</th><th style="width:50px;text-align:center">YA</th><th style="width:50px;text-align:center">TIDAK</th></tr></thead>
  <tbody>${rows}</tbody>
</table>
<p><strong>Catatan:</strong><br>
- Beri tanda (v) pada kolom Ya bila indikator dari kriteria sesuai dengan penilaian.<br>
- Termasuk keluarga miskin bila terdapat minimal 5 indikator / kriteria yang di beri tanda v.<br>
- ${catatan}</p>
<p>Demikian Surat Keterangan Miskin (SKM) ini dibuat dengan sebenarnya dan apabila ternyata terbukti tidak benar, maka saya selaku lurah sanggup mengganti biaya pengobatan yang telah dikeluarkan oleh Rumah Sakit.</p>
<div class="peruntukan-box"><strong>Dibuat Untuk:</strong> ${peruntukan}</div>`;

        } else if (tipe === 'sktm') {
            const nomorrtSktm = $('.inp-sktm-nomorrt-' + id).val().trim() || '.........';
            const tglrtSktm = $('.inp-sktm-tglrt-' + id).val().trim() || '..............................';
            const nominalSktm = $('.inp-sktm-nominal-' + id).val().trim() || '1.500.000';
            htmlResult = `<p>berdasarkan surat pengantar RT dan RW Nomor ${nomorrtSktm} Tanggal ${tglrtSktm} Adalah benar penduduk desa rambipuji dan berdomisili pada alamat tersebut diatas, yang bersangkutan adalah <strong>Keluarga Tidak Mampu/Pra sejahtera/Ekonomi lemah</strong> dengan penghasilan kurang dari Rp. ${nominalSktm},- per bulan.</p>
<div class="peruntukan-box"><strong>Dibuat Untuk:</strong> ${peruntukan}</div>`;

        } else {
            const ket = $('.inp-umum-ket-' + id).val() || '-';
            htmlResult = `<p>${ket}</p><div class="peruntukan-box"><strong>Dibuat Untuk / Keperluan:</strong> ${peruntukan}</div>`;
        }

        // Tuliskan ke textarea keterangan_admin
        const ketEl = $('#keterangan-' + id);
        ketEl.val(htmlResult.trim());
        if (ketEl.length) {
            autoResizeTextarea(ketEl[0]);
        }

        // Update live preview
        $('.preview-box-' + id).html(htmlResult.trim() || '<span class="text-muted font-italic">Keterangan belum diisi...</span>');
    }

    function autoResizeTextarea(el) {
        if (!el) return;
        el.style.setProperty('overflow-y', 'hidden', 'important');
        el.style.setProperty('overflow-x', 'hidden', 'important');
        el.style.setProperty('resize', 'none', 'important');
        el.style.setProperty('max-height', 'none', 'important');
        el.style.setProperty('min-height', '0px', 'important');
        el.style.setProperty('height', '0px', 'important');

        if (el.scrollHeight > 0) {
            const cs = window.getComputedStyle(el);
            const borderY = (parseFloat(cs.borderTopWidth) || 0) + (parseFloat(cs.borderBottomWidth) || 0);
            el.style.setProperty('height', Math.max(el.scrollHeight + borderY + 2, 44) + 'px', 'important');
        } else {
            el.style.setProperty('height', 'auto', 'important');
        }
    }

    function resizeAllTextareas(containerEl) {
        $(containerEl).find('textarea').each(function () {
            autoResizeTextarea(this);
        });
    }

    const WILAYAH_API = 'https://www.emsifa.com/api-wilayah-indonesia/api';
    let cachedProvinces = null;

    function populateWilayahSelect(selectEl, items, placeholder) {
        selectEl.empty().append(`<option value="">${placeholder}</option>`);
        if (Array.isArray(items)) {
            items.forEach(function (item) {
                selectEl.append(`<option value="${item.id}">${item.name}</option>`);
            });
        }
        selectEl.prop('disabled', !items || items.length === 0);
    }

    function loadProvinces(modal) {
        const selects = $(modal).find('.sel-wilayah-propinsi');
        if (!selects.length) return;

        const applyProvinces = function (data) {
            selects.each(function () {
                const selectEl = $(this);
                if (selectEl.find('option').length <= 1) {
                    populateWilayahSelect(selectEl, data, '- Pilih Propinsi -');
                }
            });
        };

        if (cachedProvinces) {
            applyProvinces(cachedProvinces);
            return;
        }

        fetch(`${WILAYAH_API}/provinces.json`)
            .then(res => res.ok ? res.json() : [])
            .then(data => {
                cachedProvinces = data;
                applyProvinces(data);
            })
            .catch(() => {
                // Jika offline/gagal, admin tetap bisa mengisi manual di kolom sebelah
            });
    }

    function initKeteranganForm(scopeEl) {
        const $scope = $(scopeEl || document);
        const container = $scope.find('.form-spesifik-container');
        if (!container.length) return;

        const id = container.data('id');
        const tipe = container.data('tipe');

        if ($scope.find('.sel-wilayah-propinsi').length) {
            loadProvinces($scope);
        }

        const currentVal = $('#keterangan-' + id).val();
        if (!currentVal || currentVal.trim() === '') {
            compileKeterangan(id, tipe);
        } else {
            $('.preview-box-' + id).html(currentVal);
        }

        resizeAllTextareas($scope);
        requestAnimationFrame(function () {
            resizeAllTextareas($scope);
        });
        setTimeout(function () {
            resizeAllTextareas($scope);
        }, 80);
    }

    window.initKeteranganForm = initKeteranganForm;

    $(document).ready(function () {
        resizeAllTextareas(document);

        // Responsif saat ukuran layar berubah (desktop / mobile)
        $(window).on('resize', function () {
            resizeAllTextareas(document);
        });

        // Event listener saat modal Setuju Admin dibuka
        $('[id^="modalSetujuiAdmin-"]').on('shown.bs.modal', function () {
            initKeteranganForm(this);
        });

        // Auto-resize textarea ketika berpindah tab (Form Keterangan <-> Editor)
        $(document).on('shown.bs.tab', '.nav-tabs-keterangan a[data-toggle="tab"]', function (e) {
            const targetSelector = $(e.target).attr('href') || $(e.target).data('target');
            if (targetSelector) {
                resizeAllTextareas($(targetSelector));
                setTimeout(function () {
                    resizeAllTextareas($(targetSelector));
                }, 50);
            }
        });

        $(document).on('click', '.nav-tabs-keterangan a[data-toggle="tab"]', function () {
            const targetSelector = $(this).attr('href') || $(this).data('target');
            if (targetSelector) {
                setTimeout(function () {
                    resizeAllTextareas($(targetSelector));
                }, 200);
            }
        });

        // Auto-resize saat mengetik / menekan Enter / paste / cut di textarea manapun di form keterangan
        $(document).on('input keyup change paste cut', '.form-spesifik-container textarea, textarea.auto-resize-textarea, textarea.textarea-keterangan-admin', function () {
            const el = this;
            autoResizeTextarea(el);
            setTimeout(function () {
                autoResizeTextarea(el);
            }, 0);
        });

        // Cascading dropdown wilayah berdasarkan data-group
        $(document).on('change', '.sel-wilayah-propinsi', function () {
            const group = $(this).data('group');
            const provId = $(this).val();
            const kotaSel = $('.sel-dom-kota-' + group);
            const kecSel = $('.sel-dom-kecamatan-' + group);
            const desaSel = $('.sel-dom-desa-' + group);

            populateWilayahSelect(kotaSel, [], '- Pilih Kota / Kabupaten -');
            populateWilayahSelect(kecSel, [], '- Pilih Kecamatan -');
            populateWilayahSelect(desaSel, [], '- Pilih Kelurahan / Desa -');

            if (!provId) return;
            fetch(`${WILAYAH_API}/regencies/${provId}.json`)
                .then(res => res.ok ? res.json() : [])
                .then(data => populateWilayahSelect(kotaSel, data, '- Pilih Kota / Kabupaten -'))
                .catch(() => {});
        });

        $(document).on('change', '.sel-wilayah-kota', function () {
            const group = $(this).data('group');
            const kotaId = $(this).val();
            const kecSel = $('.sel-dom-kecamatan-' + group);
            const desaSel = $('.sel-dom-desa-' + group);

            populateWilayahSelect(kecSel, [], '- Pilih Kecamatan -');
            populateWilayahSelect(desaSel, [], '- Pilih Kelurahan / Desa -');

            if (!kotaId) return;
            fetch(`${WILAYAH_API}/districts/${kotaId}.json`)
                .then(res => res.ok ? res.json() : [])
                .then(data => populateWilayahSelect(kecSel, data, '- Pilih Kecamatan -'))
                .catch(() => {});
        });

        $(document).on('change', '.sel-wilayah-kecamatan', function () {
            const group = $(this).data('group');
            const kecId = $(this).val();
            const desaSel = $('.sel-dom-desa-' + group);

            populateWilayahSelect(desaSel, [], '- Pilih Kelurahan / Desa -');

            if (!kecId) return;
            fetch(`${WILAYAH_API}/villages/${kecId}.json`)
                .then(res => res.ok ? res.json() : [])
                .then(data => populateWilayahSelect(desaSel, data, '- Pilih Kelurahan / Desa -'))
                .catch(() => {});
        });

        // Tombol format B / I untuk editor teks domisili
        $(document).on('click', '.btn-dom-format', function () {
            const id = $(this).data('id');
            const tag = $(this).data('tag');
            const textarea = $('.inp-dom-teks-' + id)[0];
            if (!textarea) return;

            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const val = textarea.value;
            const selected = val.substring(start, end);
            const wrapped = `<${tag}>${selected}</${tag}>`;

            textarea.value = val.substring(0, start) + wrapped + val.substring(end);
            textarea.focus();
            textarea.selectionStart = start + tag.length + 2;
            textarea.selectionEnd = start + tag.length + 2 + selected.length;
            $(textarea).trigger('input');
        });

        // Event listener saat input di form spesifik berubah
        $(document).on('input change', '.form-spesifik-container input, .form-spesifik-container textarea, .form-spesifik-container select', function () {
            const container = $(this).closest('.form-spesifik-container');
            const id = container.data('id');
            const tipe = container.data('tipe');

            compileKeterangan(id, tipe);
        });

        // Event listener saat user mengedit langsung di Textarea Tab Editor
        $(document).on('input propertychange', '.textarea-keterangan-admin', function () {
            const id = $(this).attr('id').replace('keterangan-', '');
            const val = $(this).val();
            $('.preview-box-' + id).html(val.trim() || '<span class="text-muted fst-italic">Keterangan belum diisi...</span>');
        });
    });

})(jQuery);