{{-- Shared Show/Detail Penduduk (single source of truth untuk Admin/Sekdes/Kades).
     Struktur, class, dan style identik dengan tampilan Admin.
     Permission dibedakan via parameter; tidak ada logic bisnis di sini.

     Parameter:
       $penduduk (model + relasi kartuKeluarga)
       $memberIndexRoute (string nama route index penduduk)
       $kkShowRoute      (null | string nama route detail KK)
       $canDelete        (bool, tombol + form hapus)
       $deleteUrl        (string URL hapus penduduk, wajib jika $canDelete)
--}}
<section class="section">

    {{-- HEADER ACTION --}}
    <div class="section-header d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                Detail Penduduk
            </h1>
            <p class="text-muted small mb-0">Informasi biodata lengkap warga Desa Rambipuji.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if($penduduk->no_kk)
                <a href="{{ route($memberIndexRoute, ['nokk' => $penduduk->no_kk]) }}" class="btn btn-outline-secondary btn-rounded px-3">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
                @if(!empty($kkShowRoute))
                <a href="{{ route($kkShowRoute, $penduduk->no_kk) }}" class="btn btn-outline-primary btn-rounded px-3" data-bs-toggle="tooltip" title="Lihat KK {{ $penduduk->no_kk }}">
                    <i class="bi bi-house-door-fill me-1"></i> Lihat KK
                </a>
                @endif
            @else
                <a href="{{ route($memberIndexRoute) }}" class="btn btn-outline-secondary btn-rounded px-3">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            @endif
            @if(!empty($canDelete))
            <form id="formHapusPenduduk" action="{{ $deleteUrl }}" method="POST" class="d-inline">
                @csrf @method('DELETE')
                <button type="button" class="btn btn-danger btn-rounded px-3 shadow-sm" onclick="hapusPenduduk()" data-bs-toggle="tooltip" title="Hapus data penduduk ini">
                    <i class="bi bi-trash me-1"></i> Hapus
                </button>
            </form>
            @endif
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    @php
        $fmtTanggal = function ($value) { if (empty($value) || $value === '-') return '-'; try { return \Carbon\Carbon::parse($value)->format('d/m/Y'); } catch (\Exception $e) { return $value; } };
        $val = function ($value) { if ($value === null || $value === '') return '-'; return $value; };
        $isLaki = in_array(strtolower(trim($penduduk->jenis_kelamin ?? '')), ['laki-laki', 'laki - laki', 'l']);
        $isPerempuan = in_array(strtolower(trim($penduduk->jenis_kelamin ?? '')), ['perempuan', 'p']);
        $usia = '-';
        if (!empty($penduduk->tanggal_lahir)) { try { $usia = \Carbon\Carbon::parse($penduduk->tanggal_lahir)->age; } catch (\Exception $e) { $usia = '-'; } }
        $kk = $penduduk->kartuKeluarga;
        $initials = strtoupper(collect(explode(' ', trim($penduduk->nama_lengkap ?? '?')))->map(fn($w) => substr($w, 0, 1))->take(2)->implode(''));
    @endphp

    <div class="section-body">
        {{-- PROFILE HEADER --}}
        <div class="hero-profile mb-3">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 position-relative" style="z-index:1;">
                <div class="d-flex align-items-center gap-4" >
                    {{-- Avatar placeholder proporsional (tidak ada kolom foto di DB, cegah broken image) --}}
                    <div style="margin-right: 10px;" class="profile-photo" data-bs-toggle="tooltip" title="{{ $isLaki ? 'Laki-laki' : ($isPerempuan ? 'Perempuan' : 'Penduduk') }}">
                        @if($isLaki)<i class="bi bi-person-fill"></i>
                        @elseif($isPerempuan)<i class="bi bi-person-fill"></i>
                        @else{{ $initials ?: '?' }}@endif
                    </div>
                    <div style="margin-right: 10px;">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h2 class="profile-nama mb-0">{{ $penduduk->nama_lengkap }}</h2>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap mt-1">
                            <span class="profile-nik">{{ $penduduk->nik }}</span>
                        </div>
                        <div class="small mt-1" style="color:#dbeafe;">Nomor KK : <strong class="text-white">{{ $penduduk->no_kk ?? '-' }}</strong></div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="hero-pill">@if($isLaki)<i class="bi bi-gender-male"></i>Laki-laki @elseif($isPerempuan)<i class="bi bi-gender-female"></i>Perempuan @else<i class="bi bi-person"></i>{{ $penduduk->jenis_kelamin ?? '-' }}@endif</span>
                    @if($usia !== '-')<span class="hero-pill"><i class="bi bi-cake2-fill"></i>{{ $usia }} Tahun</span>@endif
                    @if($kk && $kk->dusun)<span class="hero-pill"><i class="bi bi-geo-alt-fill"></i>Dusun {{ $kk->dusun }}</span>@endif
                </div>
            </div>
        </div>

        {{-- IDENTITAS --}}
        <div class="card card-modern mb-4">
            <div class="card-body p-4">
                <div class="section-title-wrap">
                    <div class="section-icon"><i class="bi bi-person-vcard-fill"></i></div>
                    <div><h6 class="mb-0">Identitas Penduduk</h6><small class="text-muted">Biodata pokok sesuai dokumen kependudukan.</small></div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-upc-scan"></i></div>
                            <div><div class="info-box-label">NIK</div><div class="info-box-val"><code>{{ $val($penduduk->nik) }}</code></div></div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-person-fill"></i></div>
                            <div><div class="info-box-label">Nama Lengkap</div><div class="info-box-val">{{ $val($penduduk->nama_lengkap) }}</div></div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-geo-alt-fill"></i></div>
                            <div><div class="info-box-label">Tempat Lahir</div><div class="info-box-val">{{ $val($penduduk->tempat_lahir) }}</div></div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-calendar-event"></i></div>
                            <div><div class="info-box-label">Tanggal Lahir</div><div class="info-box-val">{{ $fmtTanggal($penduduk->tanggal_lahir) }} </div></div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-briefcase-fill"></i></div>
                            <div><div class="info-box-label">Pekerjaan</div><div class="info-box-val">{{ $val($penduduk->pekerjaan) }}</div></div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-bookmark-heart-fill"></i></div>
                            <div><div class="info-box-label">Agama</div><div class="info-box-val">{{ $val($penduduk->agama) }}</div></div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-mortarboard-fill"></i></div>
                            <div><div class="info-box-label">Pendidikan Terakhir</div><div class="info-box-val">{{ $val($penduduk->pendidikan) }}</div></div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-box"><div class="info-box-icon danger"><i class="bi bi-droplet-fill"></i></div>
                            <div><div class="info-box-label">Golongan Darah</div><div class="info-box-val">{{ $val($penduduk->golongan_darah) }}</div></div></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- DATA KELUARGA --}}
        <div class="card card-modern mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2"
                    style="margin-bottom:16px;padding-bottom:10px;border-bottom:1px solid #f1f5f9;margin-right:15px;">
                    <div class="d-flex align-items-center">
                        <div class="section-icon" style="margin-right:10px;">
                            <i class="bi bi-people-fill"></i>
                        </div>

                        <div>
                            <h6 class="mb-0 fw-bold" style="font-size:.95rem;color:#1e293b;">
                                Data Keluarga
                            </h6>
                            <small class="text-muted">
                                Relasi KK dan status dalam keluarga.
                            </small>
                        </div>
                    </div>

                    @if($penduduk->no_kk && !empty($kkShowRoute))
                        <a href="{{ route($kkShowRoute, $penduduk->no_kk) }}"
                        class="btn btn-primary btn-rounded btn-sm px-3 shadow-sm">
                            <i class="bi bi-house-door-fill me-1" style="margin-right: 5px;"></i>Lihat KK
                        </a>
                    @endif
                </div>
                <div class="row g-3">
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-card-heading"></i></div>
                            <div><div class="info-box-label">Nomor Kartu Keluarga</div><div class="info-box-val">
                                @if($penduduk->no_kk && !empty($kkShowRoute))<a href="{{ route($kkShowRoute, $penduduk->no_kk) }}" class="text-primary text-decoration-none fw-bold"><code>{{ $penduduk->no_kk }}</code> <i class="bi bi-box-arrow-up-right small"></i></a>
                                @else<span>-</span>@endif
                            </div></div></div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon danger"><i class="bi bi-heart-fill"></i></div>
                            <div><div class="info-box-label">Status Perkawinan</div><div class="info-box-val">{{ $val($penduduk->status_perkawinan) }}</div></div></div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-calendar-check"></i></div>
                            <div><div class="info-box-label">Tanggal Perkawinan</div><div class="info-box-val">{{ $fmtTanggal($penduduk->tanggal_perkawinan) }}</div></div></div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-diagram-3-fill"></i></div>
                            <div><div class="info-box-label">Status Hubungan Keluarga</div><div class="info-box-val"><span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3">{{ $val($penduduk->status_keluarga) }}</span></div></div></div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-person"></i></div>
                            <div><div class="info-box-label">Nama Ayah Kandung</div><div class="info-box-val">{{ $val($penduduk->nama_ayah) }}</div></div></div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-person"></i></div>
                            <div><div class="info-box-label">Nama Ibu Kandung</div><div class="info-box-val">{{ $val($penduduk->nama_ibu) }}</div></div></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ALAMAT --}}
        @if($kk)
        <div class="card card-modern mb-4">
            <div class="card-body p-4">
                <div class="section-title-wrap">
                    <div class="section-icon"><i class="bi bi-geo-alt-fill"></i></div>
                    <div><h6 class="mb-0">Alamat Domisili</h6><small class="text-muted">Sesuai Kartu Keluarga.</small></div>
                </div>
                <div class="row g-3">
                    <div class="col-md-8 col-sm-12">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-geo"></i></div>
                            <div><div class="info-box-label">Alamat Lengkap</div><div class="info-box-val">{{ $val($kk->alamat) }}</div></div></div>
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-houses-fill"></i></div>
                            <div><div class="info-box-label">RT</div><div class="info-box-val">{{ $val($kk->rt) }}</div></div></div>
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-houses-fill"></i></div>
                            <div><div class="info-box-label">RW</div><div class="info-box-val">{{ $val($kk->rw) }}</div></div></div>
                    </div>
                    <!-- <div class="col-md-3 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-pin-map-fill"></i></div>
                            <div><div class="info-box-label">Dusun</div><div class="info-box-val">{{ $val($kk->dusun) }}</div></div></div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-building"></i></div>
                            <div><div class="info-box-label">Desa / Kelurahan</div><div class="info-box-val">{{ $val($kk->desa) }}</div></div></div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-signpost-split-fill"></i></div>
                            <div><div class="info-box-label">Kecamatan</div><div class="info-box-val">{{ $val($kk->kecamatan) }}</div></div></div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-mailbox"></i></div>
                            <div><div class="info-box-label">Kode Pos</div><div class="info-box-val">{{ $val($kk->kode_pos) }}</div></div></div>
                    </div>
                    <div class="col-md-6 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-map-fill"></i></div>
                            <div><div class="info-box-label">Kabupaten</div><div class="info-box-val">{{ $val($kk->kabupaten) }}</div></div></div>
                    </div>
                    <div class="col-md-6 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-globe-americas"></i></div>
                            <div><div class="info-box-label">Provinsi</div><div class="info-box-val">{{ $val($kk->provinsi) }}</div></div></div>
                    </div> -->
                </div>
            </div>
        </div>
        @endif

        {{-- INFORMASI TAMBAHAN --}}
        <div class="card card-modern mb-4">
            <div class="card-body p-4">
                <div class="section-title-wrap">
                    <div class="section-icon"><i class="bi bi-file-earmark-person-fill"></i></div>
                    <div><h6 class="mb-0">Dokumen &amp; Status Kewarganegaraan</h6><small class="text-muted">Data administrasi kependudukan.</small></div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon success"><i class="bi bi-flag-fill"></i></div>
                            <div><div class="info-box-label">Kewarganegaraan</div><div class="info-box-val"><span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">{{ $val($penduduk->kewarganegaraan) }}</span></div></div></div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-pass-fill"></i></div>
                            <div><div class="info-box-label">No. KITAP (Khusus WNA)</div><div class="info-box-val">{{ $val($penduduk->no_kitap) }}</div></div></div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-journal-text"></i></div>
                            <div><div class="info-box-label">No. Paspor</div><div class="info-box-val">{{ $val($penduduk->no_paspor) }}</div></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
    if (window.jQuery && $.fn.tooltip) { $('[data-bs-toggle="tooltip"]').tooltip(); }
    @if(!empty($canDelete))
    function hapusPenduduk() {
        Swal.fire({
            title: 'Hapus Data Penduduk?', text: 'Data "{{ addslashes($penduduk->nama_lengkap) }}" (NIK {{ $penduduk->nik }}) akan dihapus permanen!',
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc3545', cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus!', cancelButtonText: 'Batal'
        }).then((result) => { if (result.isConfirmed) { document.getElementById('formHapusPenduduk').submit(); } });
    }
    @endif
</script>
@endpush
