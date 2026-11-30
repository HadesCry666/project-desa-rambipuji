{{-- Shared Master Penduduk index (single source of truth untuk Admin/Sekdes/Kades).
     Struktur, class, dan style identik dengan tampilan Admin.
     Permission dibedakan via parameter; tidak ada logic bisnis di sini.

     Parameter:
       $master_penduduk (Paginator penduduk)
       $searchAction    (string URL form pencarian)
       $storeAction     (string URL simpan penduduk, wajib jika $canCreate)
       $backToKkUrl    (null | string URL kembali ke Master KK, tampil saat ?nokk=)
       $canCreate       (bool, tombol Tambah + modal)
       $canEdit         (bool, tombol Edit)
       $canDelete       (bool, tombol Hapus)
       $detailRoute     (null | string nama route detail penduduk)
       $deleteRoute     (null | string nama route hapus penduduk)
--}}
@php
    $no_kk = request('nokk');
@endphp

<section class="section">
    <div class="section-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold text-dark mb-1">Master Data Penduduk</h1>
            <p class="text-muted small mb-0">Kelola biodata seluruh warga & anggota keluarga Desa Rambipuji.</p>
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

    @if($no_kk)
    <div class="alert alert-info d-flex align-items-center justify-content-between mb-3">
        <div>
            <i class="fas fa-users me-2"></i>
            <strong>Menampilkan anggota keluarga dengan No. KK: {{ $no_kk }}</strong>
        </div>
        @if(!empty($backToKkUrl))
        <a href="{{ $backToKkUrl }}" class="btn btn-sm btn-outline-primary btn-rounded px-3">
            <i class="fas fa-arrow-left me-1"></i> Kembali ke Kartu Keluarga
        </a>
        @endif
    </div>
    @endif

    <div class="section-body">
        <div class="row">
            <div class="col-12">
                <div class="card card-modern">

                    <!-- CARD HEADER -->
                    <div class="card-header bg-white py-3 border-bottom-0">
                        <div class="d-flex justify-content-between w-100 align-items-center gap-2 flex-wrap">

                            <!-- Kiri: Pencarian -->
                            <form class="d-flex" action="{{ $searchAction }}" method="get">
                                @if($no_kk)
                                    <input type="hidden" name="nokk" value="{{ $no_kk }}">
                                @endif
                                <input class="form-control me-2 rounded-pill px-3" type="search" name="katakunci"
                                    value="{{ Request::get('katakunci') }}"
                                    placeholder="Cari NIK / Nama">
                                <button class="btn btn-primary btn-rounded px-4"><i class="bi bi-search me-1"></i> Cari</button>
                            </form>

                            @if(!empty($canCreate))
                            <!-- Kanan: Tambah -->
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <button type="button" class="btn btn-primary btn-rounded px-4" id="btnTambahPenduduk">
                                   <i class="bi bi-person-plus-fill me-1"></i> Tambah Data
                                </button>
                            </div>
                            @endif

                        </div>
                    </div>

                    <!-- TABEL PENDUDUK (ringkas) -->
                    <div class="card-body pt-0">
                        <div class="table-responsive">
                            <table class="table table-modern w-100" id="activityTable">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="width:50px;">No</th>
                                        <th>NIK</th>
                                        <th>Nama</th>
                                        <th>Tanggal Lahir</th>
                                        <th>Jenis Kelamin</th>
                                        <th class="text-center" style="width:150px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($master_penduduk as $a)
                                    <tr>
                                        <td class="text-center fw-bold text-muted">{{ $loop->iteration + ($master_penduduk->currentPage() - 1) * $master_penduduk->perPage() }}</td>
                                        <td><span class="fw-bold text-primary"><code>{{ $a->nik }}</code></span></td>
                                        <td class="fw-semibold text-dark">{{ $a->nama_lengkap }}</td>
                                        <td class="text-muted small">{{ $a->tanggal_lahir ? \Carbon\Carbon::parse($a->tanggal_lahir)->format('d/m/Y') : '-' }}</td>
                                        <td>
                                            @if(in_array($a->jenis_kelamin, ['Laki-laki', 'Laki - Laki', 'LAKI-LAKI']))
                                                <span class="badge badge-kelamin-l">Laki-laki</span>
                                            @elseif(in_array($a->jenis_kelamin, ['Perempuan', 'PEREMPUAN']))
                                                <span class="badge badge-kelamin-p">Perempuan</span>
                                            @else
                                                <span class="badge bg-light text-muted border">{{ $a->jenis_kelamin ?? '-' }}</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if(!empty($detailRoute) || !empty($canEdit) || !empty($canDelete))
                                            <div class="action-group">
                                                @if(!empty($detailRoute))
                                                <!-- Tombol Detail -->
                                                <a href="{{ route($detailRoute, $a->nik) }}"
                                                   class="btn btn-info btn-sm btn-icon-action"
                                                   data-bs-toggle="tooltip" data-bs-placement="top" title="Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @endif

                                                @if(!empty($canEdit))
                                                <!-- Tombol Edit -->
                                                <a href="#"
                                                   class="btn btn-warning btn-sm btn-icon-action btn-edit"
                                                   data-bs-toggle="tooltip" data-bs-placement="top" title="Edit"
                                                    data-nik="{{ $a->nik }}"
                                                    data-nama_lengkap="{{ $a->nama_lengkap }}"
                                                    data-no_kk="{{ $a->no_kk }}"
                                                    data-tempat_lahir="{{ $a->tempat_lahir }}"
                                                    data-tanggal_lahir="{{ $a->tanggal_lahir }}"
                                                    data-jenis_kelamin="{{ $a->jenis_kelamin }}"
                                                    data-agama="{{ $a->agama }}"
                                                    data-pendidikan="{{ $a->pendidikan }}"
                                                    data-pekerjaan="{{ $a->pekerjaan }}"
                                                    data-golongan_darah="{{ $a->golongan_darah }}"
                                                    data-status_perkawinan="{{ $a->status_perkawinan }}"
                                                    data-tanggal_perkawinan="{{ $a->tanggal_perkawinan }}"
                                                    data-status_keluarga="{{ $a->status_keluarga }}"
                                                    data-kewarganegaraan="{{ $a->kewarganegaraan }}"
                                                    data-no_kitap="{{ $a->no_kitap }}"
                                                    data-no_paspor="{{ $a->no_paspor }}"
                                                    data-nama_ayah="{{ $a->nama_ayah }}"
                                                    data-nama_ibu="{{ $a->nama_ibu }}">
                                                   <i class="fas fa-pencil-alt"></i>
                                                </a>
                                                @endif

                                                @if(!empty($canDelete) && !empty($deleteRoute))
                                                <!-- Tombol Hapus -->
                                                <form id="formHapus{{ $a->nik }}" action="{{ route($deleteRoute, $a->nik) }}"
                                                    method="POST"
                                                    style="display:inline;">
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="button"
                                                        class="btn btn-danger btn-sm btn-icon-action btndeletependuduk"
                                                        data-bs-toggle="tooltip" data-bs-placement="top" title="Hapus"
                                                        data-id="{{ $a->nik }}"
                                                        data-nama_lengkap="{{ $a->nama_lengkap }}">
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
                                        <td colspan="6" class="text-center py-4 text-muted">Belum ada data penduduk.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- PAGINATION -->
                        <div class="mt-3">
                            {{ $master_penduduk->links('pagination::bootstrap-5') }}
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</section>

@if(!empty($canCreate))
<!-- MODAL TAMBAH / EDIT -->
<div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="anggotaForm" action="{{ $storeAction }}" method="POST">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="modal-header">
                    <h5 class="modal-title fs-5" id="exampleModalLabel">Tambah Anggota Keluarga</h5>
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

                    <div class="mb-3">
                        <label class="form-label">No. KK</label>
                        <input type="text" class="form-control @error('no_kk') is-invalid @enderror" name="no_kk"
                            value="{{ old('no_kk', $no_kk) }}" pattern="[0-9]{16}" maxlength="16"
                            title="Masukkan 16 digit angka" placeholder="16 digit Nomor KK" required>
                        @error('no_kk')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                    <!-- Form Inputs -->
                    <div class="mb-3">
                        <label class="form-label">NIK</label>
                        <input type="text"
                            class="form-control @error('nik') is-invalid @enderror"
                            name="nik"
                            value="{{ old('nik') }}"
                            pattern="[0-9]{16}" maxlength="16"
                            title="Masukkan 16 digit angka"
                            placeholder="16 digit NIK"
                            required>
                        @error('nik')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" name="nama_lengkap" value="{{ old('nama_lengkap') }}" maxlength="50" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jenis Kelamin</label>
                        <select id="jenis_kelamin" class="form-control selectric" name="jenis_kelamin" required>
                            <option value="" selected disabled> -- Pilih Jenis Kelamin -- </option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                    <div class="mb-3 row">
                        <div class="col">
                            <label class="form-label">Tempat Lahir</label>
                            <input type="text" class="form-control" name="tempat_lahir" value="{{ old('tempat_lahir') }}" maxlength="30" required>
                        </div>
                        <div class="col">
                            <label class="form-label">Tanggal Lahir</label>
                            <input type="date" class="form-control" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" required>
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <div class="col">
                            <label class="form-label">Agama</label>
                            <select class="form-control selectric" name="agama" required>
                                <option value="" selected disabled> -- Pilih Agama -- </option>
                                <option value="Islam">ISLAM</option>
                                <option value="Kristen">KRISTEN</option>
                                <option value="Katholik">KATHOLIK</option>
                                <option value="Hindu">HINDU</option>
                                <option value="Budha">BUDHA</option>
                                <option value="Konghucu">KONGHUCU</option>
                            </select>
                        </div>
                        <div class="col">
                            <label class="form-label">Pendidikan</label>
                            <select class="form-control selectric" name="pendidikan" required>
                                <option value="" selected disabled> -- Pilih Pendidikan -- </option>
                                <option>TIDAK / BELUM SEKOLAH</option>
                                <option>BELUM TAMAT SD / SEDERAJAT</option>
                                <option>TAMAT SD / SEDERAJAT</option>
                                <option>SLTP / SEDERAJAT</option>
                                <option>SLTA / SEDERAJAT</option>
                                <option>Diploma I / II</option>
                                <option>AKADEMI / DIPLOMA III / S.MUDA</option>
                                <option>DIPLOMA IV / STRATA I</option>
                                <option>STRATA II</option>
                                <option>STRATA III</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pekerjaan</label>
                        <input type="text" class="form-control" name="pekerjaan" value="{{ old('pekerjaan') }}" maxlength="50" required>
                    </div>

                    <div class="mb-3 row">
                        <div class="col">
                            <label class="form-label">Golongan Darah</label>
                            <select id="golongan_darah" class="form-control selectric" name="golongan_darah">
                                <option value="" selected> -- Pilih Golongan Darah -- </option>
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="AB">AB</option>
                                <option value="O">O</option>
                            </select>
                        </div>
                        <div class="col">
                            <label class="form-label">Status Perkawinan</label>
                            <select id="status_perkawinan" class="form-control selectric" name="status_perkawinan" required>
                                <option value="" selected disabled> -- Pilih Status -- </option>
                                <option value="Belum Kawin">BELUM KAWIN</option>
                                <option value="Kawin">KAWIN</option>
                                <option value="Cerai Hidup">CERAI HIDUP</option>
                                <option value="Cerai Mati">CERAI MATI</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tanggal Perkawinan <span class="text-muted">(opsional)</span></label>
                        <input type="date" class="form-control" name="tanggal_perkawinan" value="{{ old('tanggal_perkawinan') }}">
                    </div>

                    <div class="mb-3 row">
                        <div class="col">
                            <label class="form-label">Status Keluarga</label>
                            <select id="status_keluarga" class="form-control selectric" name="status_keluarga" required>
                                <option value="" selected disabled> -- Pilih Status -- </option>
                                <option value="Kepala Keluarga">KEPALA KELUARGA</option>
                                <option value="Suami">SUAMI</option>
                                <option value="Istri">ISTRI</option>
                                <option value="Anak">ANAK</option>
                                <option value="Menantu">MENANTU</option>
                                <option value="Orang Tua">ORANG TUA</option>
                                <option value="Mertua">MERTUA</option>
                                <option value="Pembantu">PEMBANTU</option>
                                <option value="Famili Lain">FAMILI LAIN</option>
                            </select>
                        </div>
                        <div class="col">
                            <label class="form-label">Kewarganegaraan</label>
                            <select id="kewarganegaraan" class="form-control selectric" name="kewarganegaraan" required>
                                <option value="" selected disabled> -- Pilih Kewarganegaraan -- </option>
                                <option value="WNI">WNI</option>
                                <option value="WNA">WNA</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <div class="col">
                            <label class="form-label">No. KITAP <span class="text-muted">(khusus WNA)</span></label>
                            <input type="text" class="form-control" name="no_kitap" value="{{ old('no_kitap') }}" placeholder="Kosongkan jika WNI">
                        </div>
                        <div class="col">
                            <label class="form-label">No. Paspor <span class="text-muted">(opsional)</span></label>
                            <input type="text" class="form-control" name="no_paspor" value="{{ old('no_paspor') }}" placeholder="Kosongkan jika tidak ada">
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <div class="col">
                            <label class="form-label">Nama Ayah</label>
                            <input type="text" class="form-control" name="nama_ayah" value="{{ old('nama_ayah') }}" placeholder="Nama ayah kandung">
                        </div>
                        <div class="col">
                            <label class="form-label">Nama Ibu</label>
                            <input type="text" class="form-control" name="nama_ibu" value="{{ old('nama_ibu') }}" placeholder="Nama ibu kandung">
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

<!-- SCRIPTS -->
@push('scripts')
<script>
    $(document).ready(function() {
        // Inisialisasi Selectric jika belum diinisialisasi
        if ($.fn.selectric && !$('.selectric').data('selectric')) {
            $('.selectric').selectric();
        }

        // Tooltip untuk icon-only action buttons
        if ($.fn.tooltip) {
            $('[data-bs-toggle="tooltip"]').tooltip();
        }
    });
</script>
<script src="{{ asset('js/penduduk.js') }}"></script>

@if(!empty($canCreate) && $errors->any())
<script>
    document.addEventListener("DOMContentLoaded", function () {
        var modal = new bootstrap.Modal(document.getElementById('exampleModal'));
        modal.show();
    });
</script>
@endif

{{-- Auto-buka form tambah saat datang dari tombol "Tambah Penduduk" di Master KK --}}
@if(!empty($canCreate) && request('tambah'))
<script>
    document.addEventListener("DOMContentLoaded", function () {
        document.getElementById('btnTambahPenduduk')?.click();
    });
</script>
@endif
@endpush
