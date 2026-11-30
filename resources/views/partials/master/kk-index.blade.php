{{-- Shared Master KK index (single source of truth untuk Admin/Sekdes/Kades).
     Struktur, class, dan style identik dengan tampilan Admin.
     Permission dibedakan via parameter; tidak ada logic bisnis di sini.

     Parameter:
       $master_kartukeluarga (Paginator KK + relasi anggotas)
       $searchAction          (string URL form pencarian)
       $searchPlaceholder     (string, default 'Cari No KK / Nama / Alamat')
       $import                (null | ['templateUrl' => url, 'importUrl' => url])
       $canCreate             (bool, tampilkan tombol Tambah + modal)
       $storeUrl              (string URL simpan KK, wajib jika $canCreate)
       $detailRoute           (null | string nama route detail KK)
       $canEdit               (bool, tampilkan tombol Edit)
       $addMemberRoute        (null | string nama route index penduduk)
       $deleteRoute           (null | string nama route hapus KK)
--}}
<section class="section">
    <div class="section-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold text-dark mb-1">Master Kartu Keluarga</h1>
            <p class="text-muted small mb-0">Kelola data kartu keluarga beserta anggota keluarga Desa Rambipuji.</p>
        </div>
    </div>
@if(session('success'))
    <div id="alertPopup" class="alert alert-success alert-floating">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div id="alertPopup" class="alert alert-danger alert-floating">
        {{ session('error') }}
    </div>
@endif
    <div class="section-body">
        <div class="row">
            <div class="col-12">

                <div class="card card-modern">

                    <!-- CARD HEADER -->
                    <div class="card-header bg-white py-3 border-bottom-0">
                      <div class="d-flex justify-content-between w-100 align-items-center gap-2 flex-wrap">

                          <!-- KIRI : PENCARIAN -->
                          <form class="d-flex" action="{{ $searchAction }}" method="get">
                              <input class="form-control me-2 rounded-pill px-3" type="search" name="katakunci"
                                  value="{{ Request::get('katakunci') }}"
                                  placeholder="{{ $searchPlaceholder ?? 'Cari No KK / Nama / Alamat' }}">
                              <button class="btn btn-primary btn-rounded px-4"><i class="bi bi-search me-1"></i> Cari</button>
                          </form>

                          <!-- KANAN : TAMBAH + IMPORT (via PendudukImport) -->
                          @if(!empty($import) || !empty($canCreate))
                          <div class="d-flex align-items-center gap-2 flex-wrap">
                                @if(!empty($import))
                                <a href="{{ $import['templateUrl'] }}" class="btn btn-outline-secondary btn-rounded px-3" title="Unduh template Excel">
                                    <i class="bi bi-file-earmark-arrow-down me-1"></i> Template
                                </a>
                                <form id="importFormKK"
                                    action="{{ $import['importUrl'] }}"
                                    method="POST"
                                    class="m-0"
                                    enctype="multipart/form-data"
                                    title="Import Excel KK + anggota via PendudukImport">
                                    @csrf

                                    <input type="file"
                                        id="fileKK"
                                        name="file"
                                        accept=".xlsx,.xls,.csv"
                                        hidden>

                                    <button type="button"
                                            id="btnImportKK"
                                            class="btn btn-success btn-rounded px-3">
                                        <i class="bi bi-file-earmark-excel-fill me-1"></i>
                                        Import Excel
                                    </button>
                                </form>
                                @endif
                                @if(!empty($canCreate))
                                <button type="button" class="btn btn-primary btn-rounded px-4" id="btnTambah">
                                   <i class="bi bi-plus-circle me-1"></i> Tambah Data KK
                                </button>
                                @endif
                            </div>
                          @endif

                      </div>
                  </div>
                    <!-- CARD BODY -->
                    <div class="card-body pt-0">
                        <div class="table-responsive">
                            <table class="table table-modern w-100" id="activityTable">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="width:50px;">No</th>
                                        <th>No. KK</th>
                                        <th>Kepala Keluarga</th>
                                        <th class="text-center">RT</th>
                                        <th class="text-center">RW</th>
                                        <th>Dusun</th>
                                        <th class="text-center" style="width:170px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($master_kartukeluarga as $a)
                                    @php
                                        $daftarAnggota = $a->anggotas ?? $a->anggota ?? collect();
                                        $kepala = $daftarAnggota->first(function ($p) {
                                            return stripos($p->status_keluarga ?? '', 'kepala keluarga') !== false;
                                        }) ?? $daftarAnggota->first();
                                    @endphp
                                    <tr>
                                        <td class="text-center fw-bold text-muted">{{ $loop->iteration + ($master_kartukeluarga->currentPage() - 1) * $master_kartukeluarga->perPage() }}</td>
                                        <td><code class="fw-bold text-primary">{{ $a->no_kk }}</code></td>
                                        <td class="fw-semibold text-dark">{{ $kepala->nama_lengkap ?? '-' }}</td>
                                        <td class="text-center"><span class="badge bg-light text-dark border">{{ $a->rt ?? '-' }}</span></td>
                                        <td class="text-center"><span class="badge bg-light text-dark border">{{ $a->rw ?? '-' }}</span></td>
                                        <td class="text-muted">{{ $a->dusun ?? '-' }}</td>
                                        <td class="text-center">
                                            @if(!empty($detailRoute) || !empty($canEdit) || !empty($addMemberRoute) || !empty($deleteRoute))
                                            <div class="action-group">
                                                @if(!empty($detailRoute))
                                                <!-- DETAIL -->
                                                <a href="{{ route($detailRoute, $a->no_kk) }}"
                                                   class="btn btn-info btn-sm btn-icon-action"
                                                   data-bs-toggle="tooltip" data-bs-placement="top" title="Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @endif
                                                @if(!empty($canEdit))
                                                <!-- EDIT -->
                                                <button type="button"
                                                    class="btn btn-warning btn-sm btn-icon-action btnEditKeluarga"
                                                    data-bs-toggle="tooltip" data-bs-placement="top" title="Edit"
                                                    data-no_kk="{{ $a->no_kk }}"
                                                    data-nik="{{ $kepala->nik ?? '' }}"
                                                    data-nama_lengkap="{{ $kepala->nama_lengkap ?? '' }}"
                                                    data-alamat="{{ $a->alamat }}"
                                                    data-rt="{{ $a->rt }}"
                                                    data-rw="{{ $a->rw }}"
                                                    data-dusun="{{ $a->dusun }}"
                                                    data-desa="{{ $a->desa }}"
                                                    data-kecamatan="{{ $a->kecamatan }}"
                                                    data-kode_pos="{{ $a->kode_pos }}"
                                                    data-kabupaten="{{ $a->kabupaten }}"
                                                    data-provinsi="{{ $a->provinsi }}">
                                                    <i class="fas fa-pencil-alt"></i>
                                                </button>
                                                @endif
                                                @if(!empty($addMemberRoute))
                                                <!-- TAMBAH PENDUDUK -->
                                                <a href="{{ route($addMemberRoute, ['nokk' => $a->no_kk, 'tambah' => 1]) }}"
                                                   class="btn btn-success btn-sm btn-icon-action"
                                                   data-bs-toggle="tooltip" data-bs-placement="top" title="Tambah Penduduk">
                                                    <i class="fas fa-user-plus"></i>
                                                </a>
                                                @endif
                                                @if(!empty($deleteRoute))
                                                <!-- HAPUS -->
                                                <form id="formHapus{{ $a->no_kk }}" style="display:inline" action="{{ route($deleteRoute, $a->no_kk) }}" method="POST">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button"
                                                        class="btn btn-danger btn-sm btn-icon-action btnDeleteKeluarga"
                                                        data-bs-toggle="tooltip" data-bs-placement="top" title="Hapus"
                                                        data-id="{{ $a->no_kk }}" data-nama_lengkap="{{ $kepala->nama_lengkap ?? $a->no_kk }}">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                                @endif
                                            </div>
                                            @else
                                            <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">Belum ada data kartu keluarga.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- PAGINATION -->
                        <div class="mt-3">
                            {{ $master_kartukeluarga->links('pagination::bootstrap-5') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@if(!empty($canCreate))
<!-- MODAL TAMBAH / EDIT KK -->
<div class="modal fade" id="modalKeluarga" tabindex="-1" aria-labelledby="modalKeluargaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="keluargaForm" action="{{ $storeUrl }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fs-5" id="modalKeluargaLabel">Tambah Data Kartu Keluarga</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="mb-3 row">
                        <div class="col-md-6">
                            <label class="form-label">Nomor KK</label>
                            <input type="text" id="no_kk" class="form-control @error('no_kk') is-invalid @enderror" name="no_kk"
                                value="{{ old('no_kk') }}" pattern="[0-9]{16}" maxlength="16"
                                title="Masukkan 16 digit angka" placeholder="16 digit Nomor KK" required>
                            @error('no_kk')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Alamat</label>
                            <input type="text" id="alamat" class="form-control" name="alamat" value="{{ old('alamat') }}" maxlength="255" placeholder="Jalan / alamat lengkap" required>
                        </div>
                    </div>
                    <div class="mb-3 row">
                        <div class="col-md-6">
                            <label class="form-label">RT</label>
                            <input type="text" id="rt" class="form-control" name="rt" value="{{ old('rt') }}" maxlength="3" placeholder="001" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">RW</label>
                            <input type="text" id="rw" class="form-control" name="rw" value="{{ old('rw') }}" maxlength="3" placeholder="002" required>
                        </div>
                    </div>
                    <div class="mb-3 row">
                        <div class="col-md-6">
                            <label class="form-label">Dusun</label>
                            <input type="text" id="dusun" class="form-control" name="dusun" value="{{ old('dusun') }}" maxlength="50" placeholder="Nama dusun" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Desa</label>
                            <input type="text" id="desa" class="form-control" name="desa" value="{{ old('desa', 'Rambipuji') }}" maxlength="30" required>
                        </div>
                    </div>
                    <div class="mb-3 row">
                        <div class="col-md-6">
                            <label class="form-label">Kecamatan</label>
                            <input type="text" id="kecamatan" class="form-control" name="kecamatan" value="{{ old('kecamatan', 'Rambipuji') }}" maxlength="50" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kode Pos</label>
                            <input type="text" id="kode_pos" class="form-control" name="kode_pos" value="{{ old('kode_pos', '68152') }}" placeholder="68152" required>
                        </div>
                    </div>
                    <div class="mb-3 row">
                        <div class="col-md-6">
                            <label class="form-label">Kabupaten</label>
                            <input type="text" id="kabupaten" class="form-control" name="kabupaten" value="{{ old('kabupaten', 'Jember') }}" maxlength="30" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Provinsi</label>
                            <input type="text" id="provinsi" class="form-control" name="provinsi" value="{{ old('provinsi', 'Jawa Timur') }}" maxlength="30" required>
                        </div>
                    </div>
                    <hr>
                    <h6 class="fw-bold text-dark mb-1">Kepala Keluarga <span class="text-muted fw-normal small">(opsional saat tambah, wajib NIK+Nama jika diisi)</span></h6>
                    <div class="mb-3 row">
                        <div class="col-md-6">
                            <label class="form-label">NIK Kepala Keluarga</label>
                            <input type="text" id="nik" class="form-control @error('nik') is-invalid @enderror" name="nik"
                                value="{{ old('nik') }}" pattern="[0-9]{16}" maxlength="16"
                                title="Masukkan 16 digit angka" placeholder="16 digit NIK (opsional)">
                            @error('nik')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Kepala Keluarga</label>
                            <input type="text" id="nama_lengkap" class="form-control" name="nama_lengkap" value="{{ old('nama_lengkap') }}" maxlength="50" placeholder="Nama lengkap">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- SCRIPTS --}}
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $(document).ready(function() {
        if ($.fn.tooltip) {
            $('[data-bs-toggle="tooltip"]').tooltip();
        }
        @if(!empty($import))
        $('#btnImportKK').on('click', function() {
            $('#fileKK').click();
        });
        $('#fileKK').on('change', function() {
            if (this.files.length > 0) {
                $('#importFormKK').submit();
            }
        });
        @endif
    });
</script>
<script src="{{ asset('js/kartukeluarga.js') }}"></script>

@if(!empty($canCreate) && $errors->any())
<script>
    document.addEventListener("DOMContentLoaded", function () {
        var modal = new bootstrap.Modal(document.getElementById('modalKeluarga'));
        modal.show();
    });
</script>
@endif

@if(!empty($import) && session('import_errors'))
<script>
    document.addEventListener("DOMContentLoaded", function () {
        let errors = @json(session('import_errors'));
        let errorListHtml = '<ul style="text-align: left; max-height: 250px; overflow-y: auto; font-size: 14px; background-color: #f8f9fa; padding: 15px 15px 15px 35px; border-radius: 8px; border: 1px solid #dee2e6;">';
        errors.forEach(function(error) {
            errorListHtml += '<li style="margin-bottom: 5px;">' + error + '</li>';
        });
        errorListHtml += '</ul>';
        Swal.fire({
            icon: 'error',
            title: 'Import Data Gagal!',
            html: '<p style="text-align: left; margin-bottom: 10px;">Periksa kembali file Excel berikut kesalahannya:</p>' + errorListHtml,
            confirmButtonText: 'Tutup & Perbaiki Excel',
            confirmButtonColor: '#dc3545',
            width: '600px'
        });
    });
</script>
@endif

@if(!empty($import) && session('import_skipped'))
<script>
    document.addEventListener("DOMContentLoaded", function () {
        let skipped = @json(session('import_skipped'));
        let listHtml = '<ul style="text-align: left; max-height: 250px; overflow-y: auto; font-size: 14px; background-color: #fff8e1; padding: 15px 15px 15px 35px; border-radius: 8px; border: 1px solid #ffe082;">';
        skipped.forEach(function(item) {
            listHtml += '<li style="margin-bottom: 5px;">' + item + '</li>';
        });
        listHtml += '</ul>';
        Swal.fire({
            icon: 'warning',
            title: 'Sebagian Data Dilewati',
            html: '<p style="text-align: left; margin-bottom: 10px;">Data duplikat (No. KK sudah terdaftar) tidak ditimpa:</p>' + listHtml,
            confirmButtonText: 'Mengerti',
            width: '600px'
        });
    });
</script>
@endif
@endpush
