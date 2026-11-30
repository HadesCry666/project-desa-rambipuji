@extends('admin.layout.main')
@section('title', 'Surat Selesai')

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
.badge-selesai{background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;font-weight:600;padding:5px 12px;border-radius:20px;font-size:.78rem;white-space:nowrap!important;display:inline-block;}
.badge-sekdes{background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;font-weight:600;padding:5px 12px;border-radius:20px;font-size:.78rem;white-space:nowrap!important;display:inline-block;}
.badge-admin{background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;font-weight:600;padding:5px 12px;border-radius:20px;font-size:.78rem;white-space:nowrap!important;display:inline-block;}
.badge-kadus{background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;font-weight:600;padding:5px 12px;border-radius:20px;font-size:.78rem}
.badge-diajukan{background:#fef3c7;color:#d97706;border:1px solid #fde68a;font-weight:600;padding:5px 12px;border-radius:20px;font-size:.78rem}
.keterangan-preset {cursor:pointer;transition:all .15s;}
.keterangan-preset:hover{background-color:#dbeafe!important;border-color:#3b82f6!important;}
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
</style>
@endpush

@section('content')

<meta name="csrf-token" content="{{ csrf_token() }}">

<section class="section">
    <div class="section-header">
        <h1>Surat Selesai</h1>
    </div>
 
    <div class="section-body">
        <div class="row">
            <div class="col-12">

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
                        <form action="{{ route('suratselesai.index') }}" method="GET">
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
                                    <a href="{{ route('suratselesai.index') }}" class="btn btn-light btn-modern-action border px-3" title="Reset Semua Filter">
                                        <i class="fas fa-undo mr-1"></i> Reset
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card card-modern">

                    {{-- Table --}}
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-modern w100">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="width:50px">No</th>
                                        <th>Nama Pemohon</th>
                                        <th class="text-center">Jenis Surat</th>
                                        <th class="text-center">Tanggal Pengajuan</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>
                                @forelse ($datapengajuan as $a)
                                    <tr>
                                        <td class="text-center fw-bold text-muted">{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="fw-semibold">
                                                {{ $a->nama_lengkap ?? 'Warga' }}
                                            </div>
                                            <div style="font-size:11px;color:#e83e8c;">
                                                {{ $a->nik }}
                                            </div>
                                            @if(!empty($a->dusun ?? $a->nama_dusun))
                                                <div style="font-size:11px;" class="text-muted">
                                                    <i class="bi bi-geo-alt"></i> {{ $a->dusun ?? $a->nama_dusun }} @if(!empty($a->rw)) (RW {{ $a->rw }}) @endif
                                                </div>
                                            @endif
                                        </td>
                                         <td class="text-center"><span class="badge bg-light text-dark border fw-medium" style="font-size:.78rem">{{ $a->nama_surat }}</span></td>
                                        <td class="text-muted text-center">{{ $a->tanggal_diajukan ?? $a->created_at }}</td>
                                        <td class="text-center">
                                            @if($a->status == 'Selesai')
                                                <span class="badge-selesai">
                                                    <i class="bi bi-check-circle-fill me-1" style="margin-right:3px;"></i>Selesai
                                                </span>
                                            @elseif($a->status == 'Disetujui Sekretaris Desa')
                                                <span class="badge-sekdes">
                                                    <i class="bi bi-check2-all me-1" style="margin-right:3px;"></i>Disetujui Sekdes
                                                </span>
                                            @elseif($a->status == 'Disetujui Admin')
                                                <span class="badge-admin">
                                                    <i class="bi bi-clock-history me-1" style="margin-right:3px;"></i>Disetujui Admin
                                                </span>
                                            @else
                                                <span class="badge bg-secondary text-white fw-semibold px-2 py-1" style="font-size:.78rem;border-radius:20px;">
                                                    {{ $a->status }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <button class="btn btn-sm btn-info btn-rounded px-2 me-1" data-bs-toggle="modal" data-bs-target="#modalDetailAdmin-{{ $a->id_pengajuan }}" title="Lihat Detail"><i class="bi bi-eye-fill"></i></button>
                                            <a href="{{ route('suratselesai.cetak', $a->id_pengajuan) }}"
                                                class="btn btn-sm btn-danger btn-rounded px-2"
                                                title="Cetak Surat PDF">
                                                <i class="bi bi-file-earmark-pdf-fill"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">Belum ada pengajuan surat selesai.</td>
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
        </div>
    </div>
</section>


{{-- ========================= --}}
{{-- MODAL DI LUAR SECTION --}}
{{-- ========================= --}}

@foreach ($datapengajuan as $a)
{{-- MODAL DETAIL ADMIN --}}
<div class="modal fade" id="modalDetailAdmin-{{ $a->id_pengajuan }}" tabindex="-1" aria-hidden="true">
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
                                <strong>{{ $a->nama_lengkap }}</strong>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">NIK</span>
                                <code>{{ $a->nik }}</code>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Nomor HP / WhatsApp</span>
                                @if(!empty($a->akun?->no_hp ?? $a->no_hp))
                                    @php $phone = $a->akun?->no_hp ?? $a->no_hp; @endphp
                                    <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $phone)) }}" target="_blank" class="fw-semibold text-decoration-none text-success">
                                        <i class="bi bi-whatsapp me-1"></i>{{ $phone }}
                                    </a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </div>
                            <div>
                                <span class="text-muted small d-block">Alamat</span>
                                <span>{{ $a->alamat }}, RT {{ $a->rt }} / RW {{ $a->rw }} ({{ $a->dusun ?? $a->nama_dusun ?? '-' }})</span>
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
                                <span class="text-muted small d-block mb-1">Status Pengajuan</span>
                                @if($a->status == 'Selesai')
                                    <span class="badge-selesai"><i class="bi bi-check-circle-fill me-1"></i>Selesai</span>
                                @elseif($a->status == 'Disetujui Sekretaris Desa')
                                    <span class="badge-sekdes"><i class="bi bi-check2-all me-1"></i>Disetujui Sekretaris Desa</span>
                                @elseif($a->status == 'Disetujui Admin')
                                    <span class="badge-admin"><i class="bi bi-clock-history me-1"></i>Disetujui Admin</span>
                                @else
                                    <span class="badge bg-secondary">{{ $a->status }}</span>
                                @endif
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Nomor Final Surat</span>
                                <span>{{ $a->nomor_surat_keluar ?? '-' }}</span>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Nomor Registrasi</span>
                                <span>{{ $a->no_registrasi ?? '-' }}</span>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block mb-1">Jenis Surat</span>
                                <span class="badge bg-primary">{{ $a->nama_surat }}</span>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Keterangan Admin</span>
                                <span>{{ $a->keterangan_admin ?? '-' }}</span>
                            </div>
                            <div>
                                <span class="text-muted small d-block">Tanggal Pengajuan</span>
                                <span class="fw-medium">
                                    <i class="bi bi-calendar-event-fill text-primary me-2"></i>
                                    @if (!empty($a->tanggal_diajukan))
                                        {{ \Carbon\Carbon::createFromFormat('d/m/Y', $a->tanggal_diajukan)->locale('id')->translatedFormat('d F Y') }}
                                    @elseif (!empty($a->created_at))
                                        {{ \Carbon\Carbon::parse($a->created_at)->locale('id')->translatedFormat('d F Y') }}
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
                            @if(!empty($a->$foto))
                                @php 
                                    $hasAttachment = true; 
                                    $filePath = public_path($a->$foto);
                                    $fileName = basename($a->$foto);
                                    $fileSize = file_exists($filePath) ? round(filesize($filePath) / 1024, 1) . ' KB' : null;
                                @endphp
                                <div class="col-12 col-sm-6 col-md-3">
                                    <div class="card border rounded-3 overflow-hidden shadow-sm">
                                        <!-- Thumbnail 16:9 -->
                                        <div class="ratio ratio-16x9 bg-light border-bottom position-relative" style="aspect-ratio: 16/9;">
                                            <img src="{{ asset($a->$foto) }}" 
                                                 class="w-100 h-100 position-absolute top-0 start-0" 
                                                 style="object-fit: cover;" 
                                                 alt="Lampiran {{ $f }}" 
                                                 onerror="this.onerror=null;this.parentElement.innerHTML='<div class=\'d-flex align-items-center justify-content-center h-100 text-muted\'><i class=\'bi bi-file-earmark-image fs-1\'></i></div>';">
                                        </div>
                                        
                                        <!-- Body Kartu -->
                                        <div class="p-2">
                                            <div class="mb-2">
                                                @php
                                                    $berkasLabel = $a->surat?->{'berkas'.$f};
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
                                            <a href="{{ asset($a->$foto) }}" target="_blank" class="btn btn-sm btn-outline-primary w-100 py-1" style="font-size: 0.8rem;">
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
        </div>
    </div>
</div>  
@endforeach
@endsection