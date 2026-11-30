@extends('admin.layout.main')
@section('title', 'Surat Masuk Admin — Verifikasi')

@push('css-lib')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
body,.main-content{font-family:'Poppins','Plus Jakarta Sans',sans-serif!important}
.card-modern{border:1px solid #e2e8f0;border-radius:15px;box-shadow:0 4px 16px rgba(0,0,0,.03);background:#fff}
.table-modern{border-collapse:separate!important;border-spacing:0 5px!important}
.table-modern thead th{background:#f8fafc!important;color:#475569!important;font-weight:600!important;font-size:.74rem!important;text-transform:uppercase!important;letter-spacing:.6px!important;border-bottom:2px solid #e2e8f0!important;padding:13px 16px!important}
.table-modern tbody tr{background:#fff!important;transition:background .15s}
.table-modern tbody tr:hover{background:#f0f7ff!important}
.table-modern tbody td{padding:13px 16px!important;vertical-align:middle!important;border-top:1px solid #f1f5f9!important;font-size:.875rem!important}
.btn-rounded{border-radius:30px!important} 
.badge-kadus{background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;font-weight:600;padding:5px 12px;border-radius:20px;font-size:.78rem;white-space:nowrap!important;display:inline-block;}
.badge-diajukan{background:#fef3c7;color:#d97706;border:1px solid #fde68a;font-weight:600;padding:5px 12px;border-radius:20px;font-size:.78rem;white-space:nowrap!important;display:inline-block;}
.keterangan-preset {cursor:pointer;transition:all .15s;}
.keterangan-preset:hover{background-color:#dbeafe!important;border-color:#3b82f6!important;}
/* Menghilangkan scrollbar background saat modal Bootstrap aktif */
body.modal-open {
    overflow: hidden !important;
    padding-right: 0 !important;
}

/* Opsional: Sembunyikan visual scrollbar tanpa merusak fungsi scroll */
::-webkit-scrollbar {
    width: 0px;
    background: transparent;
}
/* Form Filter Modern */
.form-label-modern {
    font-size: 0.82rem;
    font-weight: 600;
    color: #475569;
    margin-bottom: 6px;
    display: block;
}
.form-control-modern {
    height: 42px !important;
    border-radius: 8px !important;
    border: 1px solid #cbd5e1 !important;
    background-color: #f8fafc !important;
    color: #1e293b !important;
    font-size: 0.85rem !important;
    padding: 8px 12px !important;
    box-shadow: none !important;
    transition: all 0.2s ease !important;
}
.form-control-modern:focus {
    background-color: #ffffff !important;
    border-color: #0057A6 !important;
    box-shadow: 0 0 0 3px rgba(0, 87, 166, 0.12) !important;
}
.custom-select-modern {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%2364748b' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e") !important;
    background-repeat: no-repeat !important;
    background-position: right 12px center !important;
    background-size: 14px 10px !important;
    appearance: none !important;
    -webkit-appearance: none !important;
    -moz-appearance: none !important;
    padding-right: 36px !important;
    cursor: pointer;
}
.btn-modern-action {
    height: 42px !important;
    border-radius: 8px !important;
    font-weight: 600 !important;
    font-size: 0.85rem !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    transition: all 0.2s ease !important;
}
.btn-modern-action:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}
.table-keterangan-input th {
    background-color: #f1f5f9 !important;
    color: #334155 !important;
    font-size: 0.8rem !important;
    font-weight: 600 !important;
    vertical-align: middle !important;
}
.table-keterangan-input td {
    padding: 6px !important;
    vertical-align: middle !important;
}
.table-keterangan-input .form-control-sm {
    font-size: 0.82rem !important;
}
.nav-tabs-keterangan {
    border-bottom: 0;
    margin-bottom: -9px;
}
.nav-tabs-keterangan .nav-link {
    font-size: 0.82rem;
    font-weight: 600;
    color: #64748b;
    border-radius: 8px 8px 0 0;
    padding: 7px 14px;
    border: 1px solid transparent;
}
.nav-tabs-keterangan .nav-link:hover {
    color: #0057A6;
    background-color: rgba(0, 87, 166, 0.04);
}
.nav-tabs-keterangan .nav-link.active {
    color: #0057A6;
    border-color: #cbd5e1 #cbd5e1 #fff;
    background-color: #fff;
}
#modalSetujuiAdmin- .card-header-keterangan,
.card-header-keterangan {
    min-height: auto !important;
    background-color: #f8fafc !important;
    border-bottom: 1px solid #cbd5e1 !important;
    padding: 8px 16px !important;
}
.preview-keterangan-box {
    background-color: #f8fafc;
    border: 1px dashed #cbd5e1;
    border-radius: 8px;
    padding: 12px;
    font-family: 'Times New Roman', Times, serif;
    font-size: 13px;
    line-height: 1.5;
    overflow: visible;
}
.preview-keterangan-box table {
    width: 100%;
    border-collapse: collapse;
    margin: 8px 0;
}
.preview-keterangan-box table.table-keterangan th,
.preview-keterangan-box table.table-keterangan td {
    border: 1px solid #000;
    padding: 3px 6px;
    font-size: 12px;
}
.preview-keterangan-box table.table-keterangan th {
    background-color: #f2f2f2;
}
.preview-keterangan-box table.table-rincian-polos td {
    padding: 2px 4px;
    font-size: 13px;
}
textarea.form-control.auto-resize-textarea,
textarea.textarea-keterangan-admin,
.form-spesifik-container textarea {
    height: auto !important;
    min-height: 64px !important;
    overflow: hidden !important;
    resize: none !important;
    max-height: none !important;
}
</style>
@endpush

@section('content')
<section class="section">
    <div class="section-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold text-dark mb-1">Surat Masuk — Verifikasi Admin</h1>
            <p class="text-muted small mb-0">Surat yang telah disetujui Kepala Dusun dan menunggu verifikasi Admin.</p>
        </div>
    </div>

    @if(session('success'))
        <div id="alertPopup" class="alert alert-success alert-floating">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-floating">
            {{ session('error') }}
        </div>
    @endif

    <div class="section-body">
        {{-- FILTER CARD MODERN --}}
        <div class="card card-modern mb-4">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap">
                <div class="d-flex align-items-center">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mr-2" style="width: 32px; height: 32px;">
                        <i class="fas fa-filter" style="font-size: 0.85rem;"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark m-0" style="font-size: 0.95rem;">Filter & Pencarian Pengajuan</h6>
                        <small class="text-muted">Saring pengajuan berdasarkan kata kunci, wilayah dusun, jenis surat, dan tanggal</small>
                    </div>
                </div>
                @if(request()->hasAny(['katakunci', 'tanggal_awal', 'tanggal_akhir', 'dusun', 'id_surat']) && (request('katakunci') || request('tanggal_awal') || request('tanggal_akhir') || request('dusun') || request('id_surat')))
                    <span class="badge badge-primary px-3 py-2 mt-2 mt-md-0" style="border-radius: 20px; font-size: 0.75rem;">
                        <i class="fas fa-check-circle mr-1"></i> Filter Diterapkan
                    </span>
                @endif
            </div>
            <div class="card-body p-4">
                <form action="{{ route('pengajuan.masuk') }}" method="GET">
                    <div class="row">
                        <!-- Baris 1: Kata Kunci, Dusun, Jenis Surat -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label-modern"><i class="fas fa-search text-muted mr-1"></i> Cari Pemohon / NIK</label>
                            <input type="text" name="katakunci" class="form-control form-control-modern" 
                                   placeholder="Ketik NIK atau nama warga..." value="{{ request('katakunci') }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label-modern"><i class="fas fa-map-marker-alt text-muted mr-1"></i> Wilayah Dusun</label>
                            <select name="dusun" class="form-control form-control-modern custom-select-modern">
                                <option value="">Semua Dusun</option>
                                @foreach($listDusun as $d)
                                    <option value="{{ $d }}" {{ request('dusun') == $d ? 'selected' : '' }}>{{ $d }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label-modern"><i class="fas fa-file-alt text-muted mr-1"></i> Jenis Surat</label>
                            <select name="id_surat" class="form-control form-control-modern custom-select-modern">
                                <option value="">Semua Jenis Surat</option>
                                @foreach($listSurat as $s)
                                    <option value="{{ $s->id_surat }}" {{ request('id_surat') == $s->id_surat ? 'selected' : '' }}>{{ $s->nama_surat }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Baris 2: Tanggal Awal, Tanggal Akhir, Tombol Aksi -->
                        <div class="col-md-4 mb-3 mb-md-0">
                            <label class="form-label-modern"><i class="far fa-calendar-alt text-muted mr-1"></i> Dari Tanggal</label>
                            <input type="date" name="tanggal_awal" class="form-control form-control-modern" 
                                   value="{{ request('tanggal_awal') }}">
                        </div>
                        <div class="col-md-4 mb-3 mb-md-0">
                            <label class="form-label-modern"><i class="far fa-calendar-alt text-muted mr-1"></i> Sampai Tanggal</label>
                            <input type="date" name="tanggal_akhir" class="form-control form-control-modern" 
                                   value="{{ request('tanggal_akhir') }}">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary btn-modern-action flex-fill mr-2">
                                <i class="fas fa-filter mr-1"></i> Terapkan Filter
                            </button>
                            <a href="{{ route('pengajuan.masuk') }}" class="btn btn-light btn-modern-action border px-3" title="Reset Semua Filter">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card card-modern">
            <div class="card-header bg-white py-3 border-bottom-0 d-flex align-items-center">
                <h4 class="fw-bold text-dark m-0">Daftar Pengajuan Surat Masuk</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-modern w-100" id="tableAdminSuratMasuk">
                        <thead>
                            <tr>
                                <th class="text-center" style="width:50px">No</th>
                                <th>Nama Pemohon</th>
                                <th class="text-center">Jenis Surat</th>
                               <th class="text-center" style="width:100px">Tanggal Pengajuan</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="width:190px">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($datapengajuan as $i => $r)
                            <tr>
                                <td class="text-center fw-bold text-muted">{{ $loop->iteration }}</td>
                                <td class="">
                                    <div class="fw-semibold">
                                        {{ $r->nama_lengkap ?? 'Warga' }}
                                    </div>
                                    <div style="font-size:11px;color:#e83e8c;">
                                        {{ $r->nik }}
                                    </div>
                                    @if(!empty($r->dusun ?? $r->nama_dusun))
                                        <div style="font-size:11px;" class="text-muted">
                                            <i class="bi bi-geo-alt"></i> {{ $r->dusun ?? $r->nama_dusun }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center"><span class="badge bg-light text-dark border fw-medium" style="font-size:.78rem">{{ $r->nama_surat }}</span></td>
                                <td class="text-muted text-center">{{ $r->tanggal_diajukan ?? $r->created_at }}</td>
                                <td class="text-center">
                                    @if($r->status == 'Disetujui Kepala Dusun')
                                        <span class="badge-kadus">Disetujui Kadus</span>
                                    @else
                                        <span class="badge-diajukan">{{ $r->status }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-info btn-rounded px-2 me-1" data-bs-toggle="modal" data-bs-target="#modalDetailAdmin-{{ $r->id_pengajuan }}"><i class="bi bi-eye-fill"></i> </button>
                                    <button class="btn btn-sm btn-success btn-rounded px-2 me-1" data-bs-toggle="modal" data-bs-target="#modalSetujuiAdmin-{{ $r->id_pengajuan }}"><i class="bi bi-check-lg"></i> </button>
                                    <button class="btn btn-sm btn-danger btn-rounded px-2" data-bs-toggle="modal" data-bs-target="#modalTolakAdmin-{{ $r->id_pengajuan }}"><i class="bi bi-x-lg"></i> </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Belum ada pengajuan surat masuk.</td>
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

{{-- ============ MODALS ============ --}}
@foreach($datapengajuan as $r)

{{-- MODAL DETAIL ADMIN --}}
<div class="modal fade" id="modalDetailAdmin-{{ $r->id_pengajuan }}" tabindex="-1" aria-hidden="true">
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
                                <strong>{{ $r->nama_lengkap }}</strong>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">NIK</span>
                                <code>{{ $r->nik }}</code>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Nomor HP / WhatsApp</span>
                                @if(!empty($r->akun?->no_hp ?? $r->no_hp))
                                    @php $phone = $r->akun?->no_hp ?? $r->no_hp; @endphp
                                    <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $phone)) }}" target="_blank" class="fw-semibold text-decoration-none text-dark">
                                        <i class="bi bi-whatsapp me-1" style="margin-right:3px;"></i>{{ $phone }}
                                    </a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </div>
                            <div>
                                <span class="text-muted small d-block">Alamat</span>
                                <span>{{ $r->alamat }}, RT {{ $r->rt }} / RW {{ $r->rw }} ({{ $r->dusun ?? $r->nama_dusun ?? '-' }})</span>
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
                                <span class="text-muted small d-block">Nomor Registrasi</span>
                                <span>{{ $r->no_registrasi ?? '-' }}</span>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block mb-2">Jenis Surat</span>
                                <span class="badge bg-primary">{{ $r->nama_surat }}</span>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Keperluan</span>
                                <span>{{ $r->keperluan }}</span>
                            </div>
                            <div>
                                <span class="text-muted small d-block">Tanggal Pengajuan</span>
                                <span class="fw-medium">
                                    <i class="bi bi-calendar-event-fill text-primary me-2"></i>
                                    @if (!empty($r->tanggal_diajukan))
                                        {{ \Carbon\Carbon::createFromFormat('d/m/Y', $r->tanggal_diajukan)->locale('id')->translatedFormat('d F Y') }}
                                    @elseif (!empty($r->created_at))
                                        {{ \Carbon\Carbon::parse($r->created_at)->locale('id')->translatedFormat('d F Y') }}
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- BARIS 2: Lampiran Dokumen di Bawah --}}
                <div class="card border-0 shadow-sm rounded-3 p-3">
                    <h6 class="fw-bold border-bottom pb-2 mb-3">
                        <i class="bi bi-paperclip me-2"></i>Lampiran Dokumen
                    </h6>
                    
                    <div class="row g-3">
                        @php $hasAttachment = false; @endphp
                        @for($f=1; $f<=8; $f++)
                            @php $foto = 'foto'.$f; @endphp
                            @if(!empty($r->$foto))
                                @php 
                                    $hasAttachment = true; 
                                    $filePath = public_path($r->$foto);
                                    $fileName = basename($r->$foto);
                                    $fileSize = file_exists($filePath) ? round(filesize($filePath) / 1024, 1) . ' KB' : null;
                                @endphp
                                <div class="col-12 col-sm-6 col-md-3">
                                    <div class="card border rounded-3 overflow-hidden shadow-sm">
                                        <!-- Thumbnail 16:9 -->
                                        <div class="ratio ratio-16x9 bg-light border-bottom position-relative" style="aspect-ratio: 16/9;">
                                            <img src="{{ asset($r->$foto) }}" 
                                                 class="w-100 h-100 position-absolute top-0 start-0" 
                                                 style="object-fit: cover;" 
                                                 alt="Lampiran {{ $f }}" 
                                                 onerror="this.onerror=null;this.parentElement.innerHTML='<div class=\'d-flex align-items-center justify-content-center h-100 text-muted\'><i class=\'bi bi-file-earmark-image fs-1\'></i></div>';">
                                        </div>
                                        
                                        <!-- Body Kartu -->
                                        <div class="p-2">
                                            <div class="mb-2">
                                                @php
                                                    $berkasLabel = $r->surat?->{'berkas'.$f};
                                                @endphp
                                                @if(!empty($berkasLabel) && $berkasLabel !== '-')
                                                    <span class="badge bg-primary text-white mb-1" style="font-size: 0.72rem;">{{ strtoupper($berkasLabel) }}</span>
                                                @else
                                                    <span class="badge bg-light text-muted border mb-1" style="font-size: 0.72rem;">Lampiran {{ $f }}</span>
                                                @endif
                                                <small class="fw-bold text-truncate d-block text-dark" title="{{ $fileName }}">
                                                    {{ $fileName }}
                                                </small>
                                                @if($fileSize)
                                                    <small class="text-muted d-block" style="font-size: 0.75rem;">({{ $fileSize }})</small>
                                                @endif
                                            </div>
                                            <a href="{{ asset($r->$foto) }}" target="_blank" class="btn btn-sm btn-outline-primary w-100 py-1" style="font-size: 0.8rem;">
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
                <button type="button" class="btn btn-secondary btn-rounded px-4" data-dismiss="modal" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-danger btn-rounded px-4" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#modalTolakAdmin-{{ $r->id_pengajuan }}">Tolak</button>
                <button type="button" class="btn btn-success btn-rounded px-4" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#modalSetujuiAdmin-{{ $r->id_pengajuan }}">Setuju</button>
            </div>
        </div>
    </div>
</div>         

{{-- MODAL SETUJUI ADMIN — FORM KETERANGAN DINAMIS PER JENIS SURAT & PERUNTUKAN --}}
<div class="modal fade" id="modalSetujuiAdmin-{{ $r->id_pengajuan }}" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <form action="{{ route('pengajuan.setuju', $r->id_pengajuan) }}" method="POST" class="d-flex flex-column w-100" style="max-height: 100%; overflow: hidden;">
                @csrf
                <div class="modal-header py-3 px-4 border-bottom bg-light" style="flex-shrink: 0;">
                    <div class="d-flex align-items-center">
                        <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center mr-3" style="width: 38px; height: 38px; flex-shrink: 0;">
                            <i class="bi bi-file-earmark-check-fill" style="font-size: 1.1rem;"></i>
                        </div>
                        <div>
                            <h5 class="modal-title font-weight-bold text-dark mb-0" style="font-size: 1.05rem;">Verifikasi &amp; Keterangan Surat</h5>
                            <small class="text-muted d-block">Isi keterangan hasil verifikasi sebelum diteruskan ke Sekretaris Desa</small>
                        </div>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body p-4" style="overflow-y: auto; flex: 1 1 auto;">
                    {{-- Ringkasan Pemohon & Surat --}}
                    <div class="card border bg-light mb-3" style="border-radius: 12px; border-color: #e2e8f0 !important;">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-sm-6 mb-2">
                                    <span class="text-muted small d-block">Nomor Registrasi Kadus</span>
                                    <strong class="text-dark">{{ $r->no_registrasi ?? '-' }}</strong>
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <span class="text-muted small d-block">Jenis Surat</span>
                                    <span class="badge badge-primary px-2 py-1">{{ $r->nama_surat }}</span>
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <span class="text-muted small d-block">Nama Pemohon</span>
                                    <strong class="text-dark">{{ $r->nama_lengkap }}</strong> <code class="ml-1 small">({{ $r->nik }})</code>
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <span class="text-muted small d-block">No. HP / WhatsApp</span>
                                    @php $phoneModal = $r->akun?->no_hp ?? $r->no_hp ?? null; @endphp
                                    @if(!empty($phoneModal))
                                        <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $phoneModal)) }}" target="_blank" class="font-weight-bold text-success text-decoration-none">
                                            <i class="bi bi-whatsapp mr-1"></i>{{ $phoneModal }}
                                        </a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                                <div class="col-12">
                                    <span class="text-muted small d-block">Keperluan Awal Warga</span>
                                    <span class="text-dark">{{ $r->keperluan ?? '-' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Form Keterangan Spesifik & Peruntukan Surat --}}
                    @include('admin.pengajuan_surat.partials.form_keterangan_modal', ['r' => $r])

                    <div class="alert alert-info border-0 py-2 px-3 small mb-0" style="border-radius: 10px;">
                        <i class="bi bi-info-circle-fill mr-1"></i>
                        Setelah disetujui, surat akan otomatis diteruskan ke <strong>Sekretaris Desa</strong> untuk validasi tahap berikutnya.
                    </div>
                </div>

                <div class="modal-footer bg-light py-3 px-4 border-top" style="flex-shrink: 0;">
                    <button type="button" class="btn btn-secondary btn-rounded px-4" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-rounded px-4">
                        <i class="bi bi-check-circle mr-1"></i> Setuju &amp; Teruskan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL TOLAK ADMIN --}}
<div class="modal fade" id="modalTolakAdmin-{{ $r->id_pengajuan }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form action="{{ route('pengajuan.tolak', $r->id_pengajuan) }}" method="POST">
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
                        <div class="mb-1"><span class="text-muted small d-block">Nomor Registrasi</span><span>{{ $r->no_registrasi ?? '-' }}</span></div>
                        <div class="mb-1"><span class="text-muted small d-block">Pemohon</span><strong>{{ $r->nama_lengkap }}</strong></div>
                        <div class="mb-1"><span class="text-muted small d-block">NIK</span><code style="font-size: 110%">{{ $r->nik }}</code></div>
                        <div><span class="text-muted small d-block mb-1">Jenis Surat</span><span class="badge bg-secondary">{{ $r->nama_surat }}</span></div>
                    </div>

                    <!-- Input Alasan Penolakan (Card dihapus agar tidak menambah ruang kosong) -->
                    <div class="mb-2">
                        <label for="keterangan_ditolak-{{ $r->id_pengajuan }}" class="fw-bold mb-1">
                            Alasan Penolakan <span class="text-danger">*</span>
                        </label>
                        <p class="text-muted small mb-2">Jelaskan alasan penolakan agar pemohon dapat mengetahuinya.</p>
                        <textarea class="form-control rounded-3" 
                                  id="keterangan_ditolak-{{ $r->id_pengajuan }}" 
                                  name="keterangan_ditolak" 
                                  rows="3" 
                                  placeholder="Tuliskan alasan penolakan secara jelas..." 
                                  required></textarea>
                    </div>
                </div>

                <!-- Footer Rapat (pt-1) -->
                <div class="modal-footer border-0 bg-white pt-1 pb-3 px-4 rounded-bottom-4">
                    <button type="button" class="btn btn-secondary btn-rounded px-4" data-dismiss="modal" data-bs-dismiss="modal">Batal</button>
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
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="{{ asset('js/keterangan_admin_surat.js') }}?v={{ filemtime(public_path('js/keterangan_admin_surat.js')) }}"></script>
<script>
$(document).ready(function () {
    $('#tableAdminSuratMasuk').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/id.json' },
        pageLength: 10, responsive: true,
        columnDefs: [{ orderable: false, targets: 6 }]
    });

    $(document).on('click', '.keterangan-preset', function () {
        const targetId = $(this).data('target');
        const text = $(this).data('text');
        $('#' + targetId).val(text);
    });
});
</script>
@endpush
@endsection