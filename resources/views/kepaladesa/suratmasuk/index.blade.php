@extends('admin.layout.main')

@section('title', 'Surat Masuk TTE Kepala Desa')

@push('css-lib')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    body, .main-content { font-family: 'Poppins', 'Plus Jakarta Sans', sans-serif !important; }
    .card-modern { border: 1px solid #e2e8f0; border-radius: 14px !important; box-shadow: 0 4px 18px rgba(0,0,0,0.03) !important; background: #ffffff; }
    .table-modern { border-collapse: separate !important; border-spacing: 0 6px !important; }
    .table-modern thead th { background-color: #f8fafc !important; color: #475569 !important; font-weight: 600 !important; text-transform: uppercase !important; font-size: 0.75rem !important; letter-spacing: 0.6px !important; border-bottom: 2px solid #e2e8f0 !important; padding: 14px 16px !important; }
    .table-modern tbody tr { background-color: #ffffff !important; box-shadow: 0 2px 6px rgba(0,0,0,0.02); border-radius: 10px !important; }
    .table-modern tbody td { padding: 14px 16px !important; vertical-align: middle !important; border-top: 1px solid #f1f5f9 !important; font-size: 0.88rem !important; }
    .btn-rounded { border-radius: 30px !important; }
    .badge-sekdes{background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;font-weight:600;padding:5px 12px;border-radius:20px;font-size:.78rem}
    /* Bulk action toolbar Kades */
    .bulk-toolbar{background:#fff!important;border:1px solid #bbf7d0!important;border-left:4px solid #198754!important;border-radius:12px!important;box-shadow:0 4px 14px rgba(25,135,84,.10)!important}
    .bulk-toolbar .bulk-icon{width:34px;height:34px;border-radius:50%;background:#198754;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0}
    .bulk-toolbar .bulk-count-badge{background:#198754;color:#fff;border-radius:20px;padding:2px 12px;font-weight:700;font-size:.85rem}
    .bulk-toolbar:not(.d-none){animation:bulkSlideIn .25s ease}
    @keyframes bulkSlideIn{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:translateY(0)}}
    @media (max-width:576px){.bulk-toolbar .btn{padding-left:.75rem!important;padding-right:.75rem!important}}
</style>
@endpush

@section('content')
<section class="section">
    <div class="section-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold text-dark mb-1">Persetujuan Surat (TTE) — Kepala Desa</h1>
            <p class="text-muted small mb-0">Verifikasi akhir dan sahkan dokumen pengajuan surat warga menggunakan Tanda Tangan Elektronik.</p>
        </div>
        <div>
            <span class="badge bg-danger rounded-pill px-3 py-2">
                <i class="bi bi-shield-lock-fill me-1"></i> Hak Akses Pengesahan TTE
            </span>
        </div>
    </div>

    @if(session('success'))
    <div id="alertPopup" class="alert alert-success alert-floating">
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
        <i class="bi bi-exclamation-circle-fill me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="section-body">
        <div class="card card-modern">
            <div class="card-header bg-white py-3 border-bottom-0 d-flex justify-content-between align-items-center">
                <h4 class="fw-bold text-dark m-0">Pengajuan Menunggu Pengesahan (Disetujui Sekretaris Desa)</h4>
                <form class="d-flex" action="{{ route('kades.suratmasuk.index') }}" method="get">
                    <input class="form-control me-2" type="search" name="katakunci" value="{{ Request::get('katakunci') }}" placeholder="Cari NIK / Nama / Surat">
                    <button class="btn btn-primary btn-rounded px-4">Cari</button>
                </form>
            </div>
            <div class="card-body">
                <div id="bulkBarKades" class="bulk-toolbar d-none align-items-center justify-content-between flex-wrap gap-2 py-2 px-3 mb-3" role="toolbar" aria-label="Bulk approval toolbar">
                    <span class="d-flex align-items-center gap-2">
                        <span class="bulk-icon" style="margin-right: 4px"><i class="bi bi-check2-circle"></i></span>
                        <span class="fw-bold text-dark"><span id="bulkCountKades" class="bulk-count-badge">0</span> Surat Dipilih</span>
                    </span>
                    <span class="d-flex gap-2">
                        <button type="button" id="btnBulkClearKades" class="btn btn-sm btn-outline-secondary btn-rounded px-3"><i class="bi bi-x-circle" style="margin-right: 4px"></i>Batalkan Pilihan</button>
                        <button type="button" id="btnBulkApproveKades" class="btn btn-sm btn-success btn-rounded px-3 fw-semibold"><i class="bi bi-check-all" style="margin-right: 4px"></i>Sahkan TTE yang Dipilih</button>
                    </span>
                </div>
                <form id="bulkFormKades" action="{{ route('kades.suratmasuk.bulk-setuju') }}" method="POST">
                    @csrf
                    <div id="bulkIdsKades"></div>
                </form>
                <div class="table-responsive">
                    <table class="table table-modern w-100" id="tableSuratMasukKades">
                        <thead>
                            <tr>
                                <th class="text-center align-middle" style="width:38px"><input type="checkbox" id="checkAllKades" class="form-check-input m-0" title="Pilih semua"></th>
                                <th class="text-center" style="width: 50px;">No</th>
                                <th>Nama Pemohon</th>
                                <th class="text-center">Jenis Surat</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="width: 250px;">Aksi TTE</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($datapengajuan as $row)
                            <tr>
                                <td class="text-center align-middle"><input type="checkbox" class="form-check-input row-check-kades m-0" value="{{ $row->id_pengajuan }}"></td>
                                <td class="text-center fw-bold text-muted">{{ $loop->iteration }}</td>
                                <td class="">
                                            <div class="fw-semibold">
                                                {{ $row->nama_lengkap ?? 'Warga' }}
                                            </div>
                                            <div style="font-size:11px;color:#e83e8c;">
                                                {{ $row->nik }}
                                            </div>
                                        </td>
                                <td class="text-center"><span class="badge bg-light text-dark border">{{ $row->nama_surat ?? 'Surat Keterangan' }}</span></td>
                                <td class="text-center">
                                    <span class="badge-sekdes">
                                        ✓ {{ $row->status }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <form action="{{ route('kades.suratmasuk.setuju', $row->id_pengajuan) }}" method="POST" style="display:inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success btn-rounded px-2 me-1">Sahkan TTE</button>
                                    </form>
                                    <button class="btn btn-sm btn-info btn-rounded px-2 me-1" data-bs-toggle="modal" data-bs-target="#modalDetailKades{{ $row->id_pengajuan }}"><i class="bi bi-eye-fill"></i> </button>
                                    
                                    <button type="button" class="btn btn-sm btn-danger btn-rounded px-2" data-bs-toggle="modal" data-bs-target="#modalTolakKades{{ $row->id_pengajuan }}"><i class="bi bi-x-lg"></i> </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada pengajuan surat yang menunggu TTE Kepala Desa.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $datapengajuan->links() }}
                </div>
            </div>
        </div>
    </div>
</section>

{{-- MODALS --}}
@foreach($datapengajuan as $row)

{{-- MODAL DETAIL KADES --}}
<div class="modal fade" id="modalDetailKades{{ $row->id_pengajuan }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Detail Pengajuan</h5>
                <button type="button" class="btn-close close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            
            <div class="modal-body p-4">
                {{-- BARIS 1: Informasi Pemohon & Informasi Surat Sejajar --}}
                <div class="row g-3 mb-3">
                    <!-- 1. Informasi Pemohon (Kiri) -->
                    <div class="col-12 col-md-6">
                        <div class="card border-0 shadow-sm rounded-3 p-3 h-100">
                            <h6 class="fw-bold border-bottom pb-2 mb-3">
                                Informasi Pemohon
                            </h6>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Nama Lengkap</span>
                                <strong>{{ $row->nama_lengkap }}</strong>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">NIK</span>
                                <code>{{ $row->nik }}</code>
                            </div>
                            <div>
                                <span class="text-muted small d-block">Alamat</span>
                                <span>{{ $row->alamat }}, RT {{ $row->rt }} / RW {{ $row->rw }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Informasi Surat (Kanan) -->
                    <div class="col-12 col-md-6">
                        <div class="card border-0 shadow-sm rounded-3 p-3 h-100">
                            <h6 class="fw-bold border-bottom pb-2 mb-3">
                                Informasi Surat
                            </h6>
                            <div class="mb-2">
                                <span class="text-muted small d-block mb-2">Jenis Surat</span>
                                <span class="badge bg-primary">{{ $row->nama_surat }}</span>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Nomor Registrasi</span>
                                <span>{{ $row->no_registrasi ?? '-' }}</span>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Keterangan Admin</span>
                                <span>{{ $row->keterangan_admin }}</span>
                            </div>
                            <div>
                                <span class="text-muted small d-block">Tanggal Pengajuan</span>
                                <span class="fw-medium">
                                    <i class="bi bi-calendar-event-fill text-primary me-2"></i>
                                    @if (!empty($row->tanggal_diajukan))
                                        {{ \Carbon\Carbon::createFromFormat('d/m/Y', $row->tanggal_diajukan)->locale('id')->translatedFormat('d F Y') }}
                                    @elseif (!empty($row->created_at))
                                        {{ \Carbon\Carbon::parse($row->created_at)->locale('id')->translatedFormat('d F Y') }}
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                {{-- BARIS 2: Nomor Final Surat --}}
                    <div class="card border-0 shadow-sm rounded-3 p-3 mb-3">
                        <h6 class="fw-bold border-bottom pb-2 mb-3">
                            Nomor Final Surat
                        </h6>

                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <span class="text-muted small d-block mb-1">
                                    Nomor Surat Keluar
                                </span>
                                <input
                                    type="text"
                                    id="nomor_surat_keluar"
                                    name="nomor_surat_keluar"
                                    class="form-control"
                                    value="{{ $row->nomor_surat_keluar ?? $previewNomorFinal ?? ($noRegistrasi ?? '') }}"
                                    readonly
                                >
                            </div>
                        </div>
                    </div>

                {{-- BARIS 3: Lampiran Dokumen di Bawah --}}
                <div class="card border-0 shadow-sm rounded-3 p-3">
                    <h6 class="fw-bold border-bottom pb-2 mb-3">
                        <i class="bi bi-paperclip me-2"></i>Lampiran Dokumen
                    </h6>
                    
                    <div class="row g-3">
                        @php $hasAttachment = false; @endphp
                        @for($f=1; $f<=8; $f++)
                            @php $foto = 'foto'.$f; @endphp
                            @if(!empty($row->$foto))
                                @php 
                                    $hasAttachment = true; 
                                    $filePath = public_path($row->$foto);
                                    $fileName = basename($row->$foto);
                                    $fileSize = file_exists($filePath) ? round(filesize($filePath) / 1024, 1) . ' KB' : null;
                                @endphp
                                <div class="col-12 col-sm-6 col-md-3">
                                    <div class="card border rounded-3 overflow-hidden shadow-sm">
                                        <!-- Thumbnail 16:9 -->
                                        <div class="ratio ratio-16x9 bg-light border-bottom position-relative" style="aspect-ratio: 16/9;">
                                            <img src="{{ asset($row->$foto) }}" 
                                                 class="w-100 h-100 position-absolute top-0 start-0" 
                                                 style="object-fit: cover;" 
                                                 alt="Lampiran {{ $f }}" 
                                                 onerror="this.onerror=null;this.parentElement.innerHTML='<div class=\'d-flex align-items-center justify-content-center h-100 text-muted\'><i class=\'bi bi-file-earmark-image fs-1\'></i></div>';">
                                        </div>
                                        
                                        <!-- Body Kartu -->
                                        <div class="p-2">
                                            <div class="mb-2">
                                                <small class="fw-bold text-truncate d-block text-dark" title="{{ $fileName }}">
                                                    {{ $fileName }}
                                                </small>
                                                @if($fileSize)
                                                    <small class="text-muted d-block" style="font-size: 0.75rem;">({{ $fileSize }})</small>
                                                @endif
                                            </div>
                                            <a href="{{ asset($row->$foto) }}" target="_blank" class="btn btn-sm btn-outline-primary w-100 py-1" style="font-size: 0.8rem;">
                                                Lihat
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endfor

                        @if(!$hasAttachment)
                            <div class="col-12 text-center text-muted py-4">
                                <i class="bi bi-folder-x fs-2 d-block mb-1"></i>
                                <small>Tidak ada lampiran dokumen yang diunggah.</small>
                            </div>
                        @endif
                    </div>
                </div>

            </div>
            <div class="modal-footer bg-white py-3 px-4">
                <button type="button" class="btn btn-secondary btn-rounded px-4" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-danger btn-rounded px-4" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#modalTolakKades{{ $row->id_pengajuan }}">Tolak</button>
                <form action="{{ route('kades.suratmasuk.setuju', $row->id_pengajuan) }}" method="POST" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-success btn-rounded px-4">Sahkan TTE Sekarang</button>
                </form>
            </div>
        </div>
    </div>
</div>  

{{-- MODALS TOLAK --}}
<div class="modal fade" id="modalTolakKades{{ $row->id_pengajuan }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form action="{{ route('kades.suratmasuk.tolak', $row->id_pengajuan) }}" method="POST">
                @csrf
                <!-- Header -->
                <div class="modal-header rounded-top-4 py-3 px-4">
                    <h5 class="modal-title fw-bold">Tolak Pengajuan Surat</h5>
                    <button type="button" class="btn-close close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>

                <!-- Body dengan padding rapat (pb-2) -->
                <div class="modal-body px-4 pt-3 pb-2">
                    <!-- Ringkasan Data Pemohon -->
                    <div class="card border-0 bg-light rounded-3 p-3 mb-3">
                        <div class="mb-1"><span class="text-muted small d-block">Pemohon</span><strong>{{ $row->nama_lengkap }}</strong></div>
                        <div class="mb-1"><span class="text-muted small d-block">NIK</span><code style="font-size: 110%">{{ $row->nik }}</code></div>
                        <div><span class="text-muted small d-block mb-1">Jenis Surat</span><span class="badge bg-secondary">{{ $row->nama_surat }}</span></div>
                    </div>

                    <!-- Input Alasan Penolakan (Card dihapus agar tidak menambah ruang kosong) -->
                    <div class="mb-2">
                        <label for="keterangan_ditolak-{{ $row->id_pengajuan }}" class="fw-bold mb-1">
                            Alasan Penolakan <span class="text-danger">*</span>
                        </label>
                        <p class="text-muted small mb-2">Jelaskan alasan penolakan agar pemohon dapat mengetahuinya.</p>
                        <textarea class="form-control rounded-3" 
                                  id="keterangan_ditolak-{{ $row->id_pengajuan }}" 
                                  name="keterangan_ditolak" 
                                  rows="3" 
                                  placeholder="Tuliskan alasan penolakan secara jelas..." 
                                  required></textarea>
                    </div>
                </div>

                <!-- Footer Rapat (pt-1) -->
                <div class="modal-footer border-0 bg-white pt-1 pb-3 px-4 rounded-bottom-4">
                    <button type="button" class="btn btn-secondary btn-rounded px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-rounded px-4">
                       Tolak Pengajuan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

@push('scripts')
<script>
(function () {
    function init() {
        var checkAll = document.getElementById('checkAllKades');
        var bar = document.getElementById('bulkBarKades');
        if (!checkAll || !bar) return;
        var isProcessing = false;
        function rows() { return Array.prototype.slice.call(document.querySelectorAll('.row-check-kades')); }
        function selectedIds() {
            return rows().filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
        }
        function refresh() {
            var checked = selectedIds();
            document.getElementById('bulkCountKades').textContent = checked.length;
            if (checked.length > 0) { bar.classList.remove('d-none'); bar.classList.add('d-flex'); }
            else { bar.classList.add('d-none'); bar.classList.remove('d-flex'); }
            var total = rows().length;
            checkAll.checked = total > 0 && checked.length === total;
        }
        checkAll.addEventListener('change', function () {
            rows().forEach(function (c) { c.checked = checkAll.checked; });
            refresh();
        });
        document.addEventListener('change', function (e) {
            if (e.target && e.target.classList && e.target.classList.contains('row-check-kades')) refresh();
        });
        document.getElementById('btnBulkClearKades').addEventListener('click', function () {
            rows().forEach(function (c) { c.checked = false; });
            refresh();
        });
        document.getElementById('btnBulkApproveKades').addEventListener('click', function () {
            if (isProcessing) return;
            var ids = selectedIds();
            if (!ids.length) return;
            if (typeof Swal === 'undefined') {
                submitBulkForm(ids);
                return;
            }
            Swal.fire({
                title: 'Sahkan TTE Surat?',
                html: '<b>' + ids.length + ' surat</b> yang dipilih akan disahkan menggunakan TTE.<br>Pastikan surat yang dipilih sudah benar.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Sahkan',
                cancelButtonText: 'Batal',
                customClass: { popup: 'rounded-4' }
            }).then(function (result) {
                if (result.isConfirmed) processBulk(ids);
            });
        });
        function csrfToken() {
            var input = document.querySelector('#bulkFormKades input[name="_token"]');
            return input ? input.value : '';
        }
        function submitBulkForm(ids) {
            var box = document.getElementById('bulkIdsKades');
            box.innerHTML = '';
            ids.forEach(function (id) {
                var input = document.createElement('input');
                input.type = 'hidden'; input.name = 'ids[]'; input.value = id;
                box.appendChild(input);
            });
            document.getElementById('bulkFormKades').submit();
        }
        function processBulk(ids) {
            isProcessing = true;
            Swal.fire({
                title: 'Mengesahkan...',
                text: 'Mohon tunggu, ' + ids.length + ' surat sedang diproses.',
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: function () { Swal.showLoading(); },
                customClass: { popup: 'rounded-4' }
            });
            var formData = new FormData();
            formData.append('_token', csrfToken());
            ids.forEach(function (id) { formData.append('ids[]', id); });
            fetch(document.getElementById('bulkFormKades').action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            }).then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, data: data };
                }).catch(function () {
                    return { ok: response.ok, data: null };
                });
            }).then(function (res) {
                isProcessing = false;
                if (res.ok && res.data && res.data.status === 'success') {
                    var count = (res.data.approved && res.data.approved.length) || ids.length;
                    Swal.fire({
                        title: 'Berhasil!',
                        text: count + ' surat berhasil disahkan menggunakan TTE.',
                        icon: 'success',
                        confirmButtonColor: '#198754',
                        confirmButtonText: 'OK',
                        customClass: { popup: 'rounded-4' }
                    }).then(function () { location.reload(); });
                } else {
                    var msg = (res.data && res.data.message) || 'Surat tidak dapat disahkan. Silakan coba kembali.';
                    Swal.fire({
                        title: 'Gagal!',
                        text: msg,
                        icon: 'error',
                        confirmButtonColor: '#dc3545',
                        confirmButtonText: 'OK',
                        customClass: { popup: 'rounded-4' }
                    });
                }
            }).catch(function () {
                isProcessing = false;
                Swal.fire({
                    title: 'Gagal!',
                    text: 'Surat tidak dapat disahkan. Silakan coba kembali.',
                    icon: 'error',
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'OK',
                    customClass: { popup: 'rounded-4' }
                });
            });
        }
        refresh();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
</script>
@endpush
@endsection
