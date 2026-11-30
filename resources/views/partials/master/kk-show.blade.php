{{-- Shared Show/Detail KK (single source of truth untuk Admin/Sekdes/Kades).
     Struktur, class, dan style identik dengan tampilan Admin.
     Permission dibedakan via parameter; tidak ada logic bisnis di sini.

     Parameter:
       $kk, $kepala (data KK + kepala keluarga)
       $indexUrl          (string URL kembali ke Master KK)
       $canDeleteKk       (bool, tombol + form hapus KK)
       $deleteKkUrl       (string URL hapus KK, wajib jika $canDeleteKk)
       $canAddMember      (bool, tombol Tambah Anggota)
       $addMemberUrl      (string URL tambah anggota [penduduk index ?nokk=&tambah=1])
       $memberShowRoute   (null | string nama route detail penduduk)
       $canDeleteMember   (bool, tombol hapus anggota)
       $memberDeleteRoute (null | string nama route hapus penduduk)
--}}
<section class="section">

    {{-- HEADER + ACTION --}}
    <div class="section-header d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                Detail Kartu Keluarga
            </h1>
            <p class="text-muted small mb-0">Informasi lengkap kartu keluarga dan anggota keluarga Desa Rambipuji.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ $indexUrl }}" class="btn btn-outline-secondary btn-rounded px-3">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Master KK
            </a>
            @if(!empty($canDeleteKk))
            <form id="formHapusKK" action="{{ $deleteKkUrl }}" method="POST" class="d-inline">
                @csrf
                @method('DELETE')
                <button type="button" class="btn btn-danger btn-rounded px-3 shadow-sm" onclick="hapusKK()" data-bs-toggle="tooltip" title="Hapus KK beserta seluruh anggotanya">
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
        $val = function ($value) { if ($value === null || $value === '') return '-'; return $value; };
        $daftarAnggota = $kk->anggotas ?? $kk->anggota ?? collect();
        $kepala = $kepala ?? ($daftarAnggota->first(function ($p) {
            return stripos($p->status_keluarga ?? '', 'kepala keluarga') !== false;
        }) ?? $daftarAnggota->first());
        $countAnggota = $daftarAnggota->count();
    @endphp

    <div class="section-body">
        {{-- HERO / SUMMARY KK --}}
        <div class="hero-kk mb-3">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 position-relative" style="z-index:1;">
                <div class="d-flex align-items-center gap-3">
                    <div class="hero-kk-icon"><i class="bi bi-person-vcard-fill"></i></div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap mt-1" style="margin-left: 10px">
                            <span class="hero-kk-number">{{ $kk->no_kk }}</span>

                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="hero-pill"><i class="bi bi-geo-alt-fill"></i>{{ $kk->dusun ? 'Dusun ' . $kk->dusun : 'Dusun -' }}</span>
                    <span class="hero-pill"><i class="bi bi-houses-fill"></i>RT {{ $val($kk->rt) }} / RW {{ $val($kk->rw) }}</span>
                    <span class="hero-pill"><i class="bi bi-people-fill"></i>{{ $countAnggota }} Anggota</span>
                </div>
            </div>
        </div>

        {{-- INFORMASI KK --}}
        <div class="card card-modern mb-4">
            <div class="card-body p-4">
                <div class="section-title-wrap">
                    <div class="section-icon"><i class="bi bi-card-text"></i></div>
                    <div><h6 class="mb-0">Informasi Kartu Keluarga</h6><small class="text-muted">Data alamat dan wilayah sesuai dokumen KK.</small></div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-upc-scan"></i></div>
                            <div><div class="info-box-label">Nomor KK</div><div class="info-box-val"><code>{{ $val($kk->no_kk) }}</code></div></div></div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-person-fill"></i></div>
                            <div><div class="info-box-label">Kepala Keluarga</div><div class="info-box-val">{{ $kepala->nama_lengkap ?? '-' }}</div></div></div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-building"></i></div>
                            <div><div class="info-box-label">Desa / Kelurahan</div><div class="info-box-val">{{ $val($kk->desa) }}</div></div></div>
                    </div>
                    <div class="col-md-8 col-sm-12">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-geo-alt-fill"></i></div>
                            <div><div class="info-box-label">Alamat Lengkap</div><div class="info-box-val">{{ $val($kk->alamat) }}</div></div></div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-signpost-split-fill"></i></div>
                            <div><div class="info-box-label">Kecamatan</div><div class="info-box-val">{{ $val($kk->kecamatan) }}</div></div></div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-map-fill"></i></div>
                            <div><div class="info-box-label">Kabupaten</div><div class="info-box-val">{{ $val($kk->kabupaten) }}</div></div></div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                         <div class="info-box"><div class="info-box-icon"><i class="bi bi-globe-americas"></i></div>
                            <div><div class="info-box-label">Provinsi</div><div class="info-box-val">{{ $val($kk->provinsi) }}</div></div></div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="info-box"><div class="info-box-icon"><i class="bi bi-mailbox"></i></div>
                            <div><div class="info-box-label">Kode Pos</div><div class="info-box-val">{{ $val($kk->kode_pos) }}</div></div></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ANGGOTA KELUARGA --}}
        <div class="card card-modern">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                    <div class="section-title-wrap border-0 p-0 mb-0">
                        <div class="section-icon"><i class="bi bi-people-fill"></i></div>
                        <div><h6 class="mb-0">Anggota Keluarga</h6><small class="text-muted">Daftar individu terdaftar dalam Kartu Keluarga No. {{ $kk->no_kk }}</small></div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2">
                            <i class="bi bi-person-check-fill me-1"></i> {{ $countAnggota }} Anggota
                        </span>
                        @if(!empty($canAddMember))
                        <a href="{{ $addMemberUrl }}" class="btn btn-success btn-rounded btn-sm px-3 shadow-sm">
                            <i class="bi bi-person-plus-fill me-1"></i> Tambah Anggota
                        </a>
                        @endif
                    </div>
                </div>
                <hr class="mt-3" style="border-color:#f1f5f9;">

                @forelse($daftarAnggota as $anggota)
                @php
                    $isLaki = in_array(strtolower(trim($anggota->jenis_kelamin ?? '')), ['laki-laki', 'laki - laki', 'l']);
                    $isPerempuan = in_array(strtolower(trim($anggota->jenis_kelamin ?? '')), ['perempuan', 'p']);
                    $statusUpper = strtoupper(trim($anggota->status_keluarga ?? ''));
                    $isKepala = str_contains($statusUpper, 'KEPALA');
                    $isIstri = str_contains($statusUpper, 'ISTRI') || str_contains($statusUpper, 'SUAMI');
                    $isAnak = str_contains($statusUpper, 'ANAK');
                    $usia = '-';
                    if (!empty($anggota->tanggal_lahir)) { try { $usia = \Carbon\Carbon::parse($anggota->tanggal_lahir)->age . ' Tahun'; } catch (\Exception $e) { $usia = '-'; } }
                    $initials = strtoupper(collect(explode(' ', trim($anggota->nama_lengkap ?? '?')))->map(fn($w) => substr($w, 0, 1))->take(2)->implode(''));
                @endphp
                <div class="member-card mb-2">
                    <div class="d-flex align-items-center gap-3 flex-grow-1" style="min-width:0;">
                        <div class="member-avatar {{ $isLaki ? 'member-avatar-l' : ($isPerempuan ? 'member-avatar-p' : 'member-avatar-d') }}" data-bs-toggle="tooltip" title="{{ $anggota->jenis_kelamin ?? '-' }}">{{ $initials ?: '?' }}</div>
                        <div style="min-width:0; margin-left: 14px;">
                            <div class="member-name text-truncate">{{ $anggota->nama_lengkap }}</div>
                            <div class="member-meta"><code>{{ $anggota->nik }}</code>
                                <span class="mx-1">&bull;</span>{{ $anggota->tanggal_lahir ? \Carbon\Carbon::parse($anggota->tanggal_lahir)->format('d/m/Y') : '-' }}{{ $usia !== '-' ? ' (' . $usia . ')' : '' }}
                            </div>
                        </div>
                    </div>
                    <div class="member-actions d-flex align-items-center gap-1">
                        @if(!empty($memberShowRoute))
                        <a href="{{ route($memberShowRoute, $anggota->nik) }}" class="btn btn-outline-primary btn-action-pill" data-bs-toggle="tooltip" title="Lihat Detail Penduduk">
                            <i class="bi bi-eye-fill"></i> Detail
                        </a>
                        @endif
                        @if(!empty($canDeleteMember) && !empty($memberDeleteRoute))
                        <form id="formHapusAnggota{{ $anggota->nik }}" action="{{ route($memberDeleteRoute, $anggota->nik) }}" method="POST" style="display:inline;">
                            @csrf @method('DELETE')
                            <input type="hidden" name="from" value="detail_kk">
                            <button type="button" class="btn btn-outline-danger icon-btn" style="width:32px;height:32px;" data-bs-toggle="tooltip" title="Hapus Anggota" onclick="hapusAnggota('{{ $anggota->nik }}', '{{ addslashes($anggota->nama_lengkap) }}')">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
                @empty
                <div class="empty-state">
                    <div class="empty-icon"><i class="bi bi-people"></i></div>
                    <h6 class="fw-bold text-dark mb-1">Belum Ada Anggota Keluarga</h6>
                    <p class="text-muted small mb-3">Belum ada anggota keluarga pada KK ini.</p>
                    @if(!empty($canAddMember))
                    <a href="{{ $addMemberUrl }}" class="btn btn-primary btn-rounded px-4">
                        <i class="bi bi-person-plus-fill me-1"></i> Tambah Anggota
                    </a>
                    @endif
                </div>
                @endforelse
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
    if (window.jQuery && $.fn.tooltip) { $('[data-bs-toggle="tooltip"]').tooltip(); }
    function hapusAnggota(nik, nama) {
        Swal.fire({
            title: 'Hapus Anggota Keluarga?', text: 'Data anggota keluarga "' + nama + '" akan dihapus dari KK ini!',
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc3545', cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus!', cancelButtonText: 'Batal'
        }).then((result) => { if (result.isConfirmed) { document.getElementById('formHapusAnggota' + nik).submit(); } });
    }
    @if(!empty($canDeleteKk))
    function hapusKK() {
        Swal.fire({
            title: 'Hapus Kartu Keluarga?', text: 'Seluruh data KK {{ $kk->no_kk }} beserta {{ $countAnggota }} anggotanya akan dihapus permanen!',
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc3545', cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus!', cancelButtonText: 'Batal'
        }).then((result) => { if (result.isConfirmed) { document.getElementById('formHapusKK').submit(); } });
    }
    @endif
</script>
@endpush
