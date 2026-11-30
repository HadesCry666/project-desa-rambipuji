@php
    $opsiPeruntukan = [
        'Kelengkapan Administrasi Registrasi Sekolah / Pendidikan',
        'Pengajuan Kredit di Bank.',
        'Kelengkapan Administrasi Rumah Sakit / Kesehatan',
        'Melamar Pekerjaan Dalam Negeri',
        'Melamar Pekerjaan Luar Negeri',
        'Kelengkapan Administrasi Pendaftaran TNI / POLRI',
        'Kelengkapan Administrasi Pendaftaran CPNS',
        'Kelengkapan Administrasi Kepegawaian',
        'Kelengkapan Administrasi Pernikahan',
        'Kelengkapan Administrasi Perijinan',
        'Kelengkapan Administrasi Penerimaan Mahasiswa Baru',
        'Kelengkapan Administrasi Pengurusan Akte Kelahiran',
        'Pindah Tempat Tinggal.',
    ];

    $namaLower = strtolower($r->nama_surat ?? '');
    $id = $r->id_pengajuan;

    // Tentukan tipe form spesifik
    $tipeForm = 'umum';
    if (str_contains($namaLower, 'kendaraan') || str_contains($namaLower, 'bermotor') || str_contains($namaLower, 'kend.')) {
        $tipeForm = 'kendaraan';
    } elseif (str_contains($namaLower, 'usaha') || str_contains($namaLower, 'sku')) {
        $tipeForm = 'sku';
    } elseif (str_contains($namaLower, 'penghasilan')) {
        $tipeForm = 'penghasilan';
    } elseif (str_contains($namaLower, 'berkelakuan baik') || str_contains($namaLower, 'skck')) {
        $tipeForm = 'skck';
    } elseif (str_contains($namaLower, 'kematian')) {
        $tipeForm = 'kematian';
    } elseif (str_contains($namaLower, 'tanah')) {
        $tipeForm = 'tanah';
    } elseif (str_contains($namaLower, 'beda identitas') || str_contains($namaLower, 'identitas')) {
        $tipeForm = 'beda_identitas';
    } elseif (str_contains($namaLower, 'belum') && (str_contains($namaLower, 'menikah') || str_contains($namaLower, 'nikah'))) {
        $tipeForm = 'belum_menikah';
    } elseif (str_contains($namaLower, 'janda') || str_contains($namaLower, 'duda')) {
        $tipeForm = 'janda_duda';
    } elseif (str_contains($namaLower, 'kenal lahir') || str_contains($namaLower, 'kelahiran')) {
        $tipeForm = 'kenal_lahir';
    } elseif (str_contains($namaLower, 'domisili lembaga') || str_contains($namaLower, 'lembaga')) {
        $tipeForm = 'domisili_lembaga';
    } elseif (str_contains($namaLower, 'pindah')) {
        $tipeForm = 'pindah';
    } elseif (str_contains($namaLower, 'domisili') || str_contains($namaLower, 'tempat tinggal')) {
        $tipeForm = 'domisili_tempat_tinggal';
    } elseif (str_contains($namaLower, 'tidak memiliki rumah') || str_contains($namaLower, 'rumah')) {
        $tipeForm = 'tidak_memiliki_rumah';
    } elseif (str_contains($namaLower, 'organisasi terlarang') || str_contains($namaLower, ' ot ') || str_ends_with($namaLower, '(ot)')) {
        $tipeForm = 'organisasi_terlarang';
    } elseif (str_contains($namaLower, 'miskin')) {
        $tipeForm = 'miskin';
    } elseif (str_contains($namaLower, 'tidak mampu') || str_contains($namaLower, 'sktm')) {
        $tipeForm = 'sktm';
    }
@endphp

<div class="card border mb-3 bg-white shadow-sm overflow-hidden" style="border-radius: 12px; border-color: #cbd5e1 !important;">
    {{-- Header Tab Navigasi --}}
    <div class="card-header card-header-keterangan d-flex justify-content-between align-items-center flex-wrap">
        <ul class="nav nav-tabs card-header-tabs nav-tabs-keterangan" id="tabKeterangan-{{ $id }}" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link active" id="tab-form-btn-{{ $id }}" data-toggle="tab" href="#tab-form-{{ $id }}" role="tab" aria-controls="tab-form-{{ $id }}" aria-selected="true">
                    <i class="bi bi-ui-checks-grid mr-1 text-primary"></i> Form Keterangan Khusus
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link" id="tab-editor-btn-{{ $id }}" data-toggle="tab" href="#tab-editor-{{ $id }}" role="tab" aria-controls="tab-editor-{{ $id }}" aria-selected="false">
                    <i class="bi bi-pencil-square mr-1 text-success"></i> Editor &amp; Pratinjau Teks
                </a>
            </li>
        </ul>
        <span class="badge badge-primary px-2 py-1 mt-1 mt-sm-0" style="font-size: 0.72rem;">
            {{ $r->nama_surat }}
        </span>
    </div>

    <div class="card-body p-3">
        <div class="tab-content" id="tabContentKeterangan-{{ $id }}">
            {{-- TAB 1: FORM SPESIFIK JENIS SURAT --}}
            <div class="tab-pane fade show active" id="tab-form-{{ $id }}" role="tabpanel" aria-labelledby="tab-form-btn-{{ $id }}">
                <div class="alert alert-light border py-2 px-3 small mb-3 text-dark" style="border-radius: 8px; background-color: #f8fafc;">
                    <i class="bi bi-info-circle-fill text-primary mr-1"></i>
                    Isi rincian keterangan khusus dan pilih peruntukan surat di bawah ini. Hasilnya akan otomatis disusun ke dalam template cetak resmi.
                </div>

                <div class="form-spesifik-container" data-id="{{ $id }}" data-tipe="{{ $tipeForm }}">
                    {{-- 1. KASUS KHUSUS: KEPEMILIKAN KENDARAAN BERMOTOR (FOTO 4 & 3) --}}
                    @if($tipeForm === 'kendaraan')
                        <div class="p-3 mb-2 rounded" style="background-color: #fffbe6; border: 1px solid #f0e2a8;">
                            <label class="font-weight-bold text-dark small mb-1 d-block">
                                <i class="bi bi-table text-primary mr-1"></i> Tabel Rincian Kendaraan Bermotor:
                            </label>
                            <p class="text-muted small mb-2">Masukkan data kendaraan pada kolom <strong>Roda Dua</strong> atau <strong>Roda Empat</strong> (boleh salah satu atau keduanya):</p>
                            
                            <div class="table-responsive bg-white rounded border">
                                <table class="table table-bordered table-sm mb-0 table-keterangan-input">
                                    <thead class="thead-light text-center">
                                        <tr>
                                            <th style="width: 40px;">No.</th>
                                            <th style="width: 170px; text-align: left;">Rincian</th>
                                            <th>Roda Dua</th>
                                            <th>Roda Empat</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="text-center font-weight-bold text-muted">1.</td>
                                            <td class="font-weight-bold">Nama Pemilik</td>
                                            <td><input type="text" class="form-control form-control-sm inp-kend-r2-{{ $id }}" data-field="pemilik_r2" value="{{ $r->nama_lengkap }}" placeholder="Nama pemilik R2" style="background-color: #f9f7d9;"></td>
                                            <td><input type="text" class="form-control form-control-sm inp-kend-r4-{{ $id }}" data-field="pemilik_r4" placeholder="Nama pemilik R4" style="background-color: #f9f7d9;"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-center font-weight-bold text-muted">2.</td>
                                            <td class="font-weight-bold">Nopol</td>
                                            <td><input type="text" class="form-control form-control-sm inp-kend-r2-{{ $id }}" data-field="nopol_r2" placeholder="Contoh: P 1234 ABC" style="background-color: #f9f7d9;"></td>
                                            <td><input type="text" class="form-control form-control-sm inp-kend-r4-{{ $id }}" data-field="nopol_r4" placeholder="Contoh: P 5678 DEF" style="background-color: #f9f7d9;"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-center font-weight-bold text-muted">3.</td>
                                            <td class="font-weight-bold">Merk</td>
                                            <td><input type="text" class="form-control form-control-sm inp-kend-r2-{{ $id }}" data-field="merk_r2" placeholder="Contoh: Honda / Yamaha" style="background-color: #f9f7d9;"></td>
                                            <td><input type="text" class="form-control form-control-sm inp-kend-r4-{{ $id }}" data-field="merk_r4" placeholder="Contoh: Toyota / Daihatsu" style="background-color: #f9f7d9;"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-center font-weight-bold text-muted">4.</td>
                                            <td class="font-weight-bold">Type</td>
                                            <td><input type="text" class="form-control form-control-sm inp-kend-r2-{{ $id }}" data-field="type_r2" placeholder="Contoh: Vario 125 / Beat" style="background-color: #f9f7d9;"></td>
                                            <td><input type="text" class="form-control form-control-sm inp-kend-r4-{{ $id }}" data-field="type_r4" placeholder="Contoh: Avanza 1.3 / Pick Up" style="background-color: #f9f7d9;"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-center font-weight-bold text-muted">5.</td>
                                            <td class="font-weight-bold">Tahun</td>
                                            <td><input type="text" class="form-control form-control-sm inp-kend-r2-{{ $id }}" data-field="tahun_r2" placeholder="Contoh: 2021" style="background-color: #f9f7d9;"></td>
                                            <td><input type="text" class="form-control form-control-sm inp-kend-r4-{{ $id }}" data-field="tahun_r4" placeholder="Contoh: 2019" style="background-color: #f9f7d9;"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-center font-weight-bold text-muted">6.</td>
                                            <td class="font-weight-bold">Warna</td>
                                            <td><input type="text" class="form-control form-control-sm inp-kend-r2-{{ $id }}" data-field="warna_r2" placeholder="Contoh: Hitam / Merah" style="background-color: #f9f7d9;"></td>
                                            <td><input type="text" class="form-control form-control-sm inp-kend-r4-{{ $id }}" data-field="warna_r4" placeholder="Contoh: Putih / Abu-abu" style="background-color: #f9f7d9;"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-center font-weight-bold text-muted">7.</td>
                                            <td class="font-weight-bold">Besaran pajak</td>
                                            <td><input type="text" class="form-control form-control-sm inp-kend-r2-{{ $id }}" data-field="pajak_r2" placeholder="Contoh: Rp 275.000 / Lunas" style="background-color: #f9f7d9;"></td>
                                            <td><input type="text" class="form-control form-control-sm inp-kend-r4-{{ $id }}" data-field="pajak_r4" placeholder="Contoh: Rp 1.800.000 / Lunas" style="background-color: #f9f7d9;"></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    {{-- 2. SURAT KETERANGAN USAHA (SKU) --}}
                    @elseif($tipeForm === 'sku')
                        <div class="row g-2 mb-2">
                            <div class="col-md-6 mb-2">
                                <label class="form-label small fw-bold mb-1">Nama Usaha / Toko</label>
                                <input type="text" class="form-control form-control-sm inp-sku-nama-{{ $id }}" placeholder="Contoh: Toko Berkah / Warung Bu Siti">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label small fw-bold mb-1">Bidang / Jenis Usaha</label>
                                <input type="text" class="form-control form-control-sm inp-sku-bidang-{{ $id }}" placeholder="Contoh: Perdagangan Sembako / Kuliner / Pertanian">
                            </div>
                            <div class="col-md-8 mb-2">
                                <label class="form-label small fw-bold mb-1">Alamat / Lokasi Tempat Usaha</label>
                                <input type="text" class="form-control form-control-sm inp-sku-lokasi-{{ $id }}" value="Desa Rambipuji, Kec. Rambipuji, Kab. Jember" placeholder="Lokasi tempat usaha">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label small fw-bold mb-1">Mulai Berjalan Sejak</label>
                                <input type="text" class="form-control form-control-sm inp-sku-tahun-{{ $id }}" placeholder="Contoh: Tahun 2020">
                            </div>
                        </div>

                    {{-- 3. SURAT KETERANGAN PENGHASILAN --}}
                    @elseif($tipeForm === 'penghasilan')
                        <div class="p-3 mb-2 rounded" style="background-color: #fffbe6; border: 1px solid #f0e2a8;">
                            <div class="form-row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label col-form-label-sm font-weight-bold text-sm-right">Penghasilan Rata-rata / Bulan:</label>
                                <div class="col-sm-8">
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">Rp.</span>
                                        </div>
                                        <input type="text" class="form-control inp-gaji-nominal-{{ $id }}" placeholder="Contoh: 2.000.000" style="background-color: #f9f7d9;">
                                        <div class="input-group-append">
                                            <span class="input-group-text">,-</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-row align-items-center">
                                <label class="col-sm-4 col-form-label col-form-label-sm font-weight-bold text-sm-right">Terbilang (dalam huruf):</label>
                                <div class="col-sm-8">
                                    <input type="text" class="form-control form-control-sm inp-gaji-terbilang-{{ $id }}" placeholder="Contoh: Dua juta Rupiah" style="background-color: #f9f7d9;">
                                </div>
                            </div>
                        </div>

                    {{-- 4. SURAT KETERANGAN BERKELAKUAN BAIK (SKCK) --}}
                    @elseif($tipeForm === 'skck')
                        <div class="p-3 mb-2 rounded" style="background-color: #fffbe6; border: 1px solid #f0e2a8;">
                            <div class="form-row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label col-form-label-sm font-weight-bold text-sm-right">Nomor Surat Pengantar RT/RW:</label>
                                <div class="col-sm-8">
                                    <input type="text" class="form-control form-control-sm inp-skck-nomorrt-{{ $id }}" placeholder="Contoh: 001/RT.03/RW.02/XI/2026" style="background-color: #f9f7d9;">
                                </div>
                            </div>
                            <div class="form-row align-items-center">
                                <label class="col-sm-4 col-form-label col-form-label-sm font-weight-bold text-sm-right">Tanggal Surat Pengantar RT/RW:</label>
                                <div class="col-sm-8">
                                    <input type="text" class="form-control form-control-sm inp-skck-tglrt-{{ $id }}" placeholder="Contoh: 25 November 2026" style="background-color: #f9f7d9;">
                                </div>
                            </div>
                        </div>

                    {{-- 5. SURAT KETERANGAN KEMATIAN --}}
                    @elseif($tipeForm === 'kematian')
                        {{-- Bagian 1: Alamat & Wilayah Almarhum/ah --}}
                        <div class="p-3 mb-3 rounded" style="background-color: #fffbe6; border: 1px solid #f0e2a8;">
                            <div class="mb-3" style="font-size: 0.85rem; color: #333;">
                                Apabila <span class="text-danger font-weight-bold">propinsi, kabupaten, kecamatan atau desa</span> tidak ada atau tidak sama dengan identitas, isi data propinsi, kabupaten, kecamatan atau desa sesuaikan dengan identitas disebelahnya.
                            </div>

                            <div class="form-row align-items-start mb-2">
                                <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">Alamat Lengkap:</label>
                                <div class="col-sm-9">
                                    <textarea class="form-control form-control-sm auto-resize-textarea inp-mati-alamat-{{ $id }}" rows="2" placeholder="Alamat Lengkap" style="resize: none; overflow: hidden;"></textarea>
                                </div>
                            </div>

                            <div class="form-row align-items-center mb-2">
                                <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">RT / RW:</label>
                                <div class="col-sm-9 d-flex align-items-center">
                                    <input type="text" class="form-control form-control-sm mr-2 inp-mati-rt-{{ $id }}" placeholder="RT" style="max-width: 110px;">
                                    <input type="text" class="form-control form-control-sm inp-mati-rw-{{ $id }}" placeholder="RW" style="max-width: 110px;">
                                </div>
                            </div>

                            @include('admin.pengajuan_surat.partials.wilayah_rows', ['group' => 'alm-' . $id, 'id' => $id])
                        </div>

                        {{-- Detail Kelahiran & Kematian --}}
                        <div class="mb-3">
                            <div class="form-row align-items-center mb-2">
                                <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">Tempat / Tgl Lahir:</label>
                                <div class="col-sm-4 mb-1 mb-sm-0">
                                    <input type="text" class="form-control form-control-sm inp-mati-tmp-lahir-{{ $id }}" placeholder="Tempat lahir">
                                </div>
                                <div class="col-sm-5">
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
                                        </div>
                                        <input type="text" class="form-control form-control-sm inp-mati-tgl-lahir-{{ $id }}" placeholder="Tgl lahir">
                                    </div>
                                </div>
                            </div>

                            <div class="form-row align-items-center mb-2">
                                <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">Tgl Kematian:</label>
                                <div class="col-sm-4 mb-1 mb-sm-0">
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
                                        </div>
                                        <input type="text" class="form-control form-control-sm inp-mati-tgl-kematian-{{ $id }}" placeholder="Tgl Kematian" style="background-color: #f9f7d9;">
                                    </div>
                                </div>
                                <div class="col-sm-5 d-flex align-items-center">
                                    <label class="col-form-label col-form-label-sm font-weight-bold mr-2 mb-0 text-nowrap">Umur :</label>
                                    <input type="text" class="form-control form-control-sm mr-2 inp-mati-umur-{{ $id }}" placeholder="Umur" style="max-width: 90px; background-color: #f9f7d9;">
                                    <span class="small font-weight-bold">Tahun</span>
                                </div>
                            </div>

                            <div class="form-row align-items-center mb-2">
                                <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">Tempat Kematian:</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control form-control-sm inp-mati-tempat-{{ $id }}" placeholder="Tempat Kematian" style="background-color: #f9f7d9;">
                                </div>
                            </div>

                            <div class="form-row align-items-center">
                                <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">Sebab Kematian:</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control form-control-sm inp-mati-sebab-{{ $id }}" placeholder="Sebab Kematian" style="background-color: #f9f7d9;">
                                </div>
                            </div>
                        </div>

                        {{-- Bagian 2: Info Data Pelapor --}}
                        <div class="p-3 mb-3 rounded" style="background-color: #fffbe6; border: 1px solid #f0e2a8; font-size: 0.85rem; color: #333;">
                            <span class="text-danger font-weight-bold d-block">Data Pelapor</span>
                            <em class="d-block">Isi Nama pelapor, tempat &amp; tanggal lahir, hubungan kerabat dan alamat pelapor</em>
                            <span>Dibawah ini dengan lengkap dan benar</span>
                        </div>

                        {{-- Form Data Pelapor --}}
                        <div class="p-3 mb-2 rounded" style="background-color: #fffbe6; border: 1px solid #f0e2a8;">
                            <div class="form-row align-items-center mb-2">
                                <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">Nama Pelapor</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control form-control-sm inp-mati-pel-nama-{{ $id }}" placeholder="Nama pelapor">
                                </div>
                            </div>

                            <div class="form-row align-items-center mb-2">
                                <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">NIK Pelapor</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control form-control-sm inp-mati-pel-nik-{{ $id }}" placeholder="NIK pelapor">
                                </div>
                            </div>

                            <div class="form-row align-items-center mb-2">
                                <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">Tempat / Tgl Lahir</label>
                                <div class="col-sm-4 mb-1 mb-sm-0">
                                    <input type="text" class="form-control form-control-sm inp-mati-pel-tmp-lahir-{{ $id }}" placeholder="Tempat lahir pelapor">
                                </div>
                                <div class="col-sm-5">
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
                                        </div>
                                        <input type="text" class="form-control form-control-sm inp-mati-pel-tgl-lahir-{{ $id }}" placeholder="Tgl lahir pelapor">
                                    </div>
                                </div>
                            </div>

                            <div class="form-row align-items-start mb-2">
                                <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">Alamat Pelapor</label>
                                <div class="col-sm-9">
                                    <textarea class="form-control form-control-sm auto-resize-textarea inp-mati-pel-alamat-{{ $id }}" rows="2" placeholder="Alamat lengkap pelapor" style="resize: none; overflow: hidden;"></textarea>
                                </div>
                            </div>

                            <div class="mb-2">
                                @include('admin.pengajuan_surat.partials.wilayah_rows', ['group' => 'pel-' . $id, 'id' => $id, 'colon' => ''])
                            </div>

                            <div class="form-row align-items-center">
                                <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">Hubungan Kerabat</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control form-control-sm inp-mati-pel-hubungan-{{ $id }}" placeholder="Hubungan kerabat pelapor - yang meninggal">
                                </div>
                            </div>
                        </div>

                    {{-- 6. SURAT KETERANGAN KEPEMILIKAN TANAH --}}
                    @elseif($tipeForm === 'tanah')
                        @include('admin.pengajuan_surat.partials.wilayah_editor_block', [
                            'id' => $id,
                            'defaultTeks' => "Adalah benar memiliki sebidang tanah dan/atau bangunan sebagai berikut :\n\nBukti Kepemilikan\t: .........................................................................\nLuas Tanah\t\t: .........................................................................\nLokasi Tanah\t\t: .........................................................................\n\t\t\t  .........................................................................\n\t\t\t  ........................................................................."
                        ])

                    {{-- 7. SURAT KETERANGAN BEDA IDENTITAS --}}
                    @elseif($tipeForm === 'beda_identitas')
                        <div class="p-3 mb-2 rounded" style="background-color: #fffbe6; border: 1px solid #f0e2a8;">
                            <div class="form-row mb-3">
                                <div class="col-md-6 mb-2 mb-md-0">
                                    <label class="small font-weight-bold mb-1 d-block">Nomor Surat Pengantar RT/RW</label>
                                    <input type="text" class="form-control form-control-sm inp-beda-nomorrt-{{ $id }}" placeholder="Contoh: 001/RT.03/RW.02/XI/2026" style="background-color: #f9f7d9;">
                                </div>
                                <div class="col-md-6">
                                    <label class="small font-weight-bold mb-1 d-block">Tanggal Surat Pengantar RT/RW</label>
                                    <input type="text" class="form-control form-control-sm inp-beda-tglrt-{{ $id }}" placeholder="Contoh: 25 November 2026" style="background-color: #f9f7d9;">
                                </div>
                            </div>

                            <div class="card border p-2 mb-2 bg-white">
                                <span class="badge badge-secondary mb-2 align-self-start">2. Kartu Jaminan Kesehatan Nasional</span>
                                <div class="form-row">
                                    <div class="col-md-4 mb-2 mb-md-0">
                                        <label class="small font-weight-bold mb-1 d-block">Nomor</label>
                                        <input type="text" class="form-control form-control-sm inp-beda-jkn-no-{{ $id }}" placeholder="Nomor Kartu JKN" style="background-color: #f9f7d9;">
                                    </div>
                                    <div class="col-md-4 mb-2 mb-md-0">
                                        <label class="small font-weight-bold mb-1 d-block">Nama</label>
                                        <input type="text" class="form-control form-control-sm inp-beda-jkn-nama-{{ $id }}" placeholder="Nama di kartu JKN" style="background-color: #f9f7d9;">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="small font-weight-bold mb-1 d-block">Tempat &amp; Tanggal Lahir</label>
                                        <input type="text" class="form-control form-control-sm inp-beda-jkn-ttl-{{ $id }}" placeholder="Contoh: Jember, 01-01-1980" style="background-color: #f9f7d9;">
                                    </div>
                                </div>
                            </div>

                            <div class="card border p-2 mb-2 bg-white">
                                <span class="badge badge-secondary mb-2 align-self-start">3. Kartu Pensiunan</span>
                                <div class="form-row">
                                    <div class="col-md-4 mb-2 mb-md-0">
                                        <label class="small font-weight-bold mb-1 d-block">Nomor</label>
                                        <input type="text" class="form-control form-control-sm inp-beda-pen-no-{{ $id }}" placeholder="Nomor Kartu Pensiunan" style="background-color: #f9f7d9;">
                                    </div>
                                    <div class="col-md-4 mb-2 mb-md-0">
                                        <label class="small font-weight-bold mb-1 d-block">Nama</label>
                                        <input type="text" class="form-control form-control-sm inp-beda-pen-nama-{{ $id }}" placeholder="Nama di kartu Pensiunan" style="background-color: #f9f7d9;">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="small font-weight-bold mb-1 d-block">Tempat &amp; Tanggal Lahir</label>
                                        <input type="text" class="form-control form-control-sm inp-beda-pen-ttl-{{ $id }}" placeholder="Contoh: Jember, 01-01-1960" style="background-color: #f9f7d9;">
                                    </div>
                                </div>
                            </div>

                            <div class="card border p-2 mb-0 bg-white">
                                <span class="badge badge-secondary mb-2 align-self-start">4. Kartu Lainnya Askes, BPJS dan sebagainya</span>
                                <div class="form-row">
                                    <div class="col-md-4 mb-2 mb-md-0">
                                        <label class="small font-weight-bold mb-1 d-block">Nomor</label>
                                        <input type="text" class="form-control form-control-sm inp-beda-lain-no-{{ $id }}" placeholder="Nomor Kartu Lainnya" style="background-color: #f9f7d9;">
                                    </div>
                                    <div class="col-md-4 mb-2 mb-md-0">
                                        <label class="small font-weight-bold mb-1 d-block">Nama</label>
                                        <input type="text" class="form-control form-control-sm inp-beda-lain-nama-{{ $id }}" placeholder="Nama di kartu lainnya" style="background-color: #f9f7d9;">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="small font-weight-bold mb-1 d-block">Tempat &amp; Tanggal Lahir</label>
                                        <input type="text" class="form-control form-control-sm inp-beda-lain-ttl-{{ $id }}" placeholder="Contoh: Jember, 01-01-1980" style="background-color: #f9f7d9;">
                                    </div>
                                </div>
                            </div>
                        </div>

                    {{-- 8. SURAT KETERANGAN BELUM PERNAH MENIKAH --}}
                    @elseif($tipeForm === 'belum_menikah')
                        @include('admin.pengajuan_surat.partials.wilayah_editor_block', [
                            'id' => $id,
                            'defaultTeks' => "Adalah benar penduduk desa rambipuji dan berdomisili pada alamat tersebut diatas. Bahwa berdasarkan pengakuan orang tua beserta yang bersangkutan sampai dengan surat keterangan ini dibuat masih <b>Belum Pernah Nikah/Kawin</b>."
                        ])

                    {{-- 9. SURAT KETERANGAN JANDA / DUDA --}}
                    @elseif($tipeForm === 'janda_duda')
                        @include('admin.pengajuan_surat.partials.wilayah_editor_block', [
                            'id' => $id,
                            'defaultTeks' => "Adalah benar penduduk desa rambipuji dan berdomisili pada alamat tersebut diatas. Bahwa sampai dengan surat keterangan ini dibuat masih <b>Berstatus (Cerai Mati/Cerai Hidup) dan Belum Menikah Kembali</b>."
                        ])

                    {{-- 10. SURAT KETERANGAN KENAL LAHIR --}}
                    @elseif($tipeForm === 'kenal_lahir')
                        @include('admin.pengajuan_surat.partials.wilayah_editor_block', [
                            'id' => $id,
                            'defaultTeks' => "Adalah benar penduduk desa rambipuji dan berdomisili pada alamat tersebut diatas."
                        ])

                    {{-- 11. SURAT KETERANGAN DOMISILI LEMBAGA --}}
                    @elseif($tipeForm === 'domisili_lembaga')
                        <div class="p-3 mb-2 rounded" style="background-color: #fffbe6; border: 1px solid #f0e2a8;">
                            <div class="form-row">
                                <div class="col-md-6 mb-2">
                                    <label class="small font-weight-bold mb-1 d-block">Nomor Surat Pengantar RT/RW</label>
                                    <input type="text" class="form-control form-control-sm inp-lem-nomorrt-{{ $id }}" placeholder="Contoh: 001/RT.03/RW.02/XI/2026" style="background-color: #f9f7d9;">
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="small font-weight-bold mb-1 d-block">Tanggal Surat Pengantar RT/RW</label>
                                    <input type="text" class="form-control form-control-sm inp-lem-tglrt-{{ $id }}" placeholder="Contoh: 25 November 2026" style="background-color: #f9f7d9;">
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="small font-weight-bold mb-1 d-block">Nama Lembaga / Yayasan / Organisasi</label>
                                    <input type="text" class="form-control form-control-sm inp-lem-nama-{{ $id }}" placeholder="Nama Lembaga / Yayasan" style="background-color: #f9f7d9;">
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="small font-weight-bold mb-1 d-block">Bidang / Jenis Kegiatan</label>
                                    <input type="text" class="form-control form-control-sm inp-lem-bidang-{{ $id }}" placeholder="Contoh: Sosial Keagamaan / Pendidikan" style="background-color: #f9f7d9;">
                                </div>
                                <div class="col-md-8 mb-2 mb-md-0">
                                    <label class="small font-weight-bold mb-1 d-block">Alamat Sekretariat</label>
                                    <input type="text" class="form-control form-control-sm inp-lem-alamat-{{ $id }}" value="Desa Rambipuji, Kec. Rambipuji, Kab. Jember" style="background-color: #f9f7d9;">
                                </div>
                                <div class="col-md-4">
                                    <label class="small font-weight-bold mb-1 d-block">Nama Pimpinan / Ketua</label>
                                    <input type="text" class="form-control form-control-sm inp-lem-pimpinan-{{ $id }}" value="{{ $r->nama_lengkap }}" placeholder="Nama Ketua / Penanggung Jawab" style="background-color: #f9f7d9;">
                                </div>
                            </div>
                        </div>

                    {{-- 12. SURAT KETERANGAN PINDAH TEMPAT TINGGAL --}}
                    @elseif($tipeForm === 'pindah')
                        <div class="row g-2 mb-2">
                            <div class="col-md-8 mb-2">
                                <label class="form-label small fw-bold mb-1">Alamat Tujuan Pindah Lengkap</label>
                                <input type="text" class="form-control form-control-sm inp-pindah-tujuan-{{ $id }}" placeholder="Dusun / Desa, Kecamatan, Kab/Kota, Provinsi">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label small fw-bold mb-1">Jumlah Anggota yang Pindah</label>
                                <input type="text" class="form-control form-control-sm inp-pindah-jumlah-{{ $id }}" placeholder="Contoh: 1 orang / 3 orang (Keluarga)">
                            </div>
                            <div class="col-12 mb-2">
                                <label class="form-label small fw-bold mb-1">Alasan Pindah</label>
                                <input type="text" class="form-control form-control-sm inp-pindah-alasan-{{ $id }}" placeholder="Contoh: Mengikuti Suami / Pekerjaan / Tempat Tinggal Baru">
                            </div>
                        </div>

                    {{-- 13. SURAT KETERANGAN DOMISILI TEMPAT TINGGAL --}}
                    @elseif($tipeForm === 'domisili_tempat_tinggal')
                        @include('admin.pengajuan_surat.partials.wilayah_editor_block', [
                            'id' => $id,
                            'defaultTeks' => "Berdasarkan surat pengantar RT dan RW Nomor : .............. tanggal ......................." . "\n" .
                                "adalah benar berdomisili pada alamat :" . "\n" .
                                ".................................................................................... , sejak ..........................." . "\n" .
                                "Dan sampai dengan diterbitkannya surat keterangan ini, yang bersangkutan masih berdomisili pada alamat dimaksud."
                        ])

                    {{-- 14. SURAT KETERANGAN TIDAK MEMILIKI RUMAH --}}
                    @elseif($tipeForm === 'tidak_memiliki_rumah')
                        <div class="p-3 mb-2 rounded" style="background-color: #fffbe6; border: 1px solid #f0e2a8;">
                            <div class="form-row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label col-form-label-sm font-weight-bold text-sm-right">Nomor Surat Pengantar RT/RW:</label>
                                <div class="col-sm-8">
                                    <input type="text" class="form-control form-control-sm inp-tmr-nomorrt-{{ $id }}" placeholder="Contoh: 001/RT.03/RW.02/XI/2026" style="background-color: #f9f7d9;">
                                </div>
                            </div>
                            <div class="form-row align-items-center">
                                <label class="col-sm-4 col-form-label col-form-label-sm font-weight-bold text-sm-right">Tanggal Surat Pengantar RT/RW:</label>
                                <div class="col-sm-8">
                                    <input type="text" class="form-control form-control-sm inp-tmr-tglrt-{{ $id }}" placeholder="Contoh: 25 November 2026" style="background-color: #f9f7d9;">
                                </div>
                            </div>
                        </div>

                    {{-- 15. SURAT KETERANGAN ORGANISASI TERLARANG (OT) --}}
                    @elseif($tipeForm === 'organisasi_terlarang')
                        <div class="p-3 mb-2 rounded" style="background-color: #fffbe6; border: 1px solid #f0e2a8;">
                            <div class="form-row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label col-form-label-sm font-weight-bold text-sm-right">Nomor Surat Pengantar RT/RW:</label>
                                <div class="col-sm-8">
                                    <input type="text" class="form-control form-control-sm inp-ot-nomorrt-{{ $id }}" placeholder="Contoh: 001/RT.03/RW.02/XI/2026" style="background-color: #f9f7d9;">
                                </div>
                            </div>
                            <div class="form-row align-items-center">
                                <label class="col-sm-4 col-form-label col-form-label-sm font-weight-bold text-sm-right">Tanggal Surat Pengantar RT/RW:</label>
                                <div class="col-sm-8">
                                    <input type="text" class="form-control form-control-sm inp-ot-tglrt-{{ $id }}" placeholder="Contoh: 25 November 2026" style="background-color: #f9f7d9;">
                                </div>
                            </div>
                        </div>

                    {{-- 16. SURAT KETERANGAN MISKIN --}}
                    @elseif($tipeForm === 'miskin')
                        <div class="p-3 mb-2 rounded" style="background-color: #fffbe6; border: 1px solid #f0e2a8;">
                            <p class="small text-muted mb-2">Beri tanda centang pada kolom <strong>YA</strong> untuk indikator yang sesuai kondisi pemohon (minimal 5 YA = miskin):</p>
                            <div class="table-responsive bg-white rounded border mb-2">
                                <table class="table table-bordered table-sm mb-0 table-keterangan-input">
                                    <thead class="thead-light text-center">
                                        <tr>
                                            <th style="width:35px">NO</th>
                                            <th>INDIKATOR</th>
                                            <th>KRITERIA</th>
                                            <th style="width:55px">YA</th>
                                            <th style="width:55px">TIDAK</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                        $indiMiskin = [
                                            ['Luas lantai rumah', '<40M2'],
                                            ['Dinding rumah', 'Bambu / tembok tanpa plester'],
                                            ['Jenis lantai rumah', 'Tanah / plester semen'],
                                            ['Penerangan rumah', 'Lampu teplok / listrik saluran'],
                                            ['Sumber air bersih', 'Sungai / sumber / sumur'],
                                            ['Tabungan/simpanan', 'Nilainya < Rp. 1.000.000,-'],
                                            ['Pekerjaan', 'Tidak bekerja / tenaga kasar'],
                                            ['Jamban keluarga', 'Tidak punya jamban'],
                                        ];
                                        @endphp
                                        @foreach($indiMiskin as $idx => $indi)
                                        <tr>
                                            <td class="text-center">{{ $idx + 1 }}</td>
                                            <td>{{ $indi[0] }}</td>
                                            <td class="text-center">{{ $indi[1] }}</td>
                                            <td class="text-center"><input type="checkbox" class="form-check-input position-static m-0 chk-miskin-ya-{{ $id }}" data-idx="{{ $idx }}"></td>
                                            <td class="text-center text-muted small auto-tidak-{{ $id }}-{{ $idx }}">—</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="mb-0">
                                <label class="small font-weight-bold mb-1 d-block">Catatan Tambahan (opsional)</label>
                                <input type="text" class="form-control form-control-sm inp-miskin-catatan-{{ $id }}" value="Yang bersangkutan tinggal dirumah orang tua." style="background-color: #f9f7d9;">
                            </div>
                        </div>

                    {{-- 17. SURAT KETERANGAN TIDAK MAMPU (SKTM) --}}
                    @elseif($tipeForm === 'sktm')
                        <div class="p-3 mb-2 rounded" style="background-color: #fffbe6; border: 1px solid #f0e2a8;">
                            <div class="form-row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label col-form-label-sm font-weight-bold text-sm-right">Nomor Surat Pengantar RT/RW:</label>
                                <div class="col-sm-8">
                                    <input type="text" class="form-control form-control-sm inp-sktm-nomorrt-{{ $id }}" placeholder="Contoh: 001/RT.03/RW.02/XI/2026" style="background-color: #f9f7d9;">
                                </div>
                            </div>
                            <div class="form-row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label col-form-label-sm font-weight-bold text-sm-right">Tanggal Surat Pengantar RT/RW:</label>
                                <div class="col-sm-8">
                                    <input type="text" class="form-control form-control-sm inp-sktm-tglrt-{{ $id }}" placeholder="Contoh: 25 November 2026" style="background-color: #f9f7d9;">
                                </div>
                            </div>
                            <div class="form-row align-items-center">
                                <label class="col-sm-4 col-form-label col-form-label-sm font-weight-bold text-sm-right">Batas Penghasilan per Bulan:</label>
                                <div class="col-sm-8">
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">kurang dari Rp.</span>
                                        </div>
                                        <input type="text" class="form-control inp-sktm-nominal-{{ $id }}" value="1.500.000" style="background-color: #f9f7d9;">
                                        <div class="input-group-append">
                                            <span class="input-group-text">,- per bulan</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    {{-- 17. SURAT LAIN-LAIN / UMUM --}}
                    @else
                        @include('admin.pengajuan_surat.partials.wilayah_editor_block', [
                            'id' => $id,
                            'defaultTeks' => "Berdasarkan surat pengantar RT dan RW Nomor ......... Tanggal ..............................\nAdalah benar penduduk desa rambipuji."
                        ])
                    @endif

                    {{-- DROPDOWN DIBUAT UNTUK / PERUNTUKAN SURAT (FOTO 3) --}}
                    <div class="mt-3 pt-3 border-top">
                        <label class="font-weight-bold text-dark small mb-1 d-block">
                            <i class="bi bi-bullseye text-primary mr-1"></i> Dibuat Untuk / Peruntukan Surat: <span class="text-danger">*</span>
                        </label>
                        <select class="form-control form-control-sm select-peruntukan-surat select-peruntukan-{{ $id }}" data-id="{{ $id }}">
                            <option value="">- Pilih Peruntukan Surat -</option>
                            @foreach($opsiPeruntukan as $idx => $peruntukan)
                                <option value="{{ $peruntukan }}">{{ $idx + 1 }}. {{ $peruntukan }}</option>
                            @endforeach
                            <option value="custom">-- Ketik Peruntukan Lainnya --</option>
                        </select>

                        <div class="box-peruntukan-custom-{{ $id }} mt-2">
                            <input type="text" class="form-control form-control-sm input-peruntukan-custom-{{ $id }}" placeholder="Tuliskan peruntukan / keperluan surat secara spesifik..." value="{{ $r->keperluan ?? '' }}" style="background-color: #f9f7d9;">
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 2: EDITOR TEKS & PRATINJAU LANGSUNG --}}
            <div class="tab-pane fade" id="tab-editor-{{ $id }}" role="tabpanel" aria-labelledby="tab-editor-btn-{{ $id }}">
                <div class="alert alert-warning py-2 px-3 small mb-3 border-0" style="border-radius: 8px;">
                    <i class="bi bi-code-slash mr-1"></i>
                    <strong>Editor Langsung:</strong> Teks di bawah otomatis ter-generate dari isian form khusus, namun Anda bebas menyunting atau menambahkan catatan langsung di sini sebelum menyetujui.
                </div>

                {{-- Textarea Keterangan Admin yang sesungguhnya dikirimkan ke database --}}
                <div class="mb-3">
                    <label class="font-weight-bold small text-dark mb-1 d-block">Keterangan Admin Final (Tersimpan ke Database): <span class="text-danger">*</span></label>
                    <textarea class="form-control rounded auto-resize-textarea textarea-keterangan-admin" 
                              id="keterangan-{{ $id }}" 
                              name="keterangan_admin" 
                              rows="5" 
                              style="resize: none; overflow: hidden;"
                              placeholder="Tuliskan atau sesuaikan keterangan surat di sini..." 
                              required></textarea>
                </div>

                <div class="mb-1">
                    <label class="font-weight-bold small text-muted mb-1 d-block"><i class="bi bi-eye mr-1"></i> Pratinjau Tampilan pada Surat:</label>
                    <div class="preview-keterangan-box preview-box-{{ $id }}">
                        <span class="text-muted font-italic">Keterangan belum diisi...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>