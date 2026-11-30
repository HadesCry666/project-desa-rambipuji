@extends('admin.layout.main')

@section('title', 'Surat Selesai (TTE) Kepala Desa')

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
    .badge-selesai { background: #dcfce7; 
    color: #15803d; 
    border: 1px solid #bbf7d0;font-weight:600;padding:5px 12px;border-radius:20px;font-size:.78rem }
    .modal-content { border-radius: 16px !important; border: 1px solid #e2e8f0; }
    .modal-header { border-bottom: 1px solid #f1f5f9; padding: 16px 24px; }
</style>
@endpush

@section('content')
<section class="section">
    <div class="section-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold text-dark mb-1">Arsip Surat Selesai TTE — Kepala Desa</h1>
            <p class="text-muted small mb-0">Arsip dokumen surat resmi desa yang telah ditandatangani secara elektronik (TTE).</p>
        </div>
        <div>
            <span class="badge bg-success rounded-pill px-3 py-2">
                <i class="bi bi-patch-check-fill me-1"></i> Terverifikasi TTE
            </span>
        </div>
    </div>

    <div class="section-body">
        <div class="card card-modern">
            <div class="card-header bg-white py-3 border-bottom-0 d-flex justify-content-between align-items-center">
                <h4 class="fw-bold text-dark m-0">Daftar Surat Disahkan</h4>
                <form class="d-flex" action="{{ route('kades.suratselesai.index') }}" method="get">
                    <input class="form-control me-2" type="search" name="katakunci" value="{{ Request::get('katakunci') }}" placeholder="Cari NIK / Nama / Surat">
                    <button class="btn btn-primary btn-rounded px-4">Cari</button>
                </form>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-modern w-100" id="tableSuratSelesaiKades">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 50px;">No</th>
                                <th>ID Pengajuan</th>
                                <th>Nama Pemohon</th>
                                <th class="text-center">Jenis Surat</th>
                                <th class="text-center">Status TTE</th>
                                <th class="text-center" style="width: 170px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($datapengajuan as $row)
                            <tr>
                                <td class="text-center fw-bold text-muted">{{ $loop->iteration }}</td>
                                <td><span class="fw-bold text-primary">#{{ $row->id_pengajuan }}</span></td>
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
                                    <span class="badge-selesai">
                                        ✓ {{ $row->status }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-info btn-rounded px-2 me-1" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalDetailKadesSelesai{{ $row->id_pengajuan }}" 
                                            title="Lihat Detail">
                                        <i class="bi bi-eye-fill"></i>
                                    </button>
                                    <a href="{{ route('kades.suratselesai.cetak', $row->id_pengajuan) }}" 
                                       target="_blank" 
                                       class="btn btn-sm btn-danger btn-rounded px-2 text-white shadow-sm" 
                                       title="Cetak Surat PDF">
                                        <i class="bi bi-file-earmark-pdf-fill me-1"></i>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada surat yang disahkan (TTE).</td>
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

{{-- ========================= --}}
{{-- MODAL DETAIL DI LUAR SECTION --}}
{{-- ========================= --}}
@foreach($datapengajuan as $row)
<div class="modal fade" id="modalDetailKadesSelesai{{ $row->id_pengajuan }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-file-earmark-check text-success me-2"></i>Detail Pengajuan Selesai #{{ $row->id_pengajuan }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4">
                {{-- BARIS 1: Informasi Pemohon & Informasi Surat --}}
                <div class="row g-3 mb-3">
                    <!-- 1. Informasi Pemohon (Kiri) -->
                    <div class="col-12 col-md-6">
                        <div class="card border-0 shadow-sm rounded-3 p-3 h-100">
                            <h6 class="fw-bold border-bottom pb-2 mb-3">
                                <i class="bi bi-person-fill text-primary me-2"></i>Informasi Pemohon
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
                                <span>{{ $row->alamat }}, RT {{ $row->rt }} / RW {{ $row->rw }} (Dusun {{ $row->dusun ?? $row->nama_dusun ?? '-' }})</span>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Informasi Surat (Kanan) -->
                    <div class="col-12 col-md-6">
                        <div class="card border-0 shadow-sm rounded-3 p-3 h-100">
                            <h6 class="fw-bold border-bottom pb-2 mb-3">
                                <i class="bi bi-envelope-paper-fill text-primary me-2"></i>Informasi Surat
                            </h6>
                            <div class="mb-2">
                                <span class="text-muted small d-block mb-1">Jenis Surat</span>
                                <span class="badge bg-primary">{{ $row->nama_surat }}</span>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Keterangan / Keperluan</span>
                                <span>{{ $row->keterangan_admin ?? $row->keperluan ?? '-' }}</span>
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

                {{-- BARIS 2: Nomor Surat --}}
                <div class="card border-0 shadow-sm rounded-3 p-3 mb-3" style="border-left: 4px solid #10b981 !important;">
                    <h6 class="fw-bold border-bottom pb-2 mb-3">
                        <i class="bi bi-hash me-2 text-success"></i>Nomor Registrasi & Nomor Surat Keluar
                    </h6>
                    <div class="row g-2">
                        <div class="col-12 col-md-6">
                            <span class="text-muted small d-block">Nomor Registrasi:</span>
                            <span class="fw-bold font-monospace text-dark">{{ $row->no_registrasi ?? '-' }}</span>
                        </div>
                        <div class="col-12 col-md-6">
                            <span class="text-muted small d-block">Nomor Surat Keluar Resmi:</span>
                            <span class="fw-bold font-monospace text-success">{{ $row->nomor_surat_keluar ?? '-' }}</span>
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
                                        <div class="ratio ratio-16x9 bg-light border-bottom position-relative" style="aspect-ratio: 16/9;">
                                            <img src="{{ asset($row->$foto) }}" 
                                                 class="w-100 h-100 position-absolute top-0 start-0" 
                                                 style="object-fit: cover;" 
                                                 alt="Lampiran {{ $f }}" 
                                                 onerror="this.onerror=null;this.parentElement.innerHTML='<div class=\'d-flex align-items-center justify-content-center h-100 text-muted\'><i class=\'bi bi-file-earmark-image fs-1\'></i></div>';">
                                        </div>
                                        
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
                                                <i class="bi bi-box-arrow-up-right me-1"></i>Lihat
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
                <a href="{{ route('kades.suratselesai.cetak', $row->id_pengajuan) }}" 
                   target="_blank" 
                   class="btn btn-danger btn-rounded px-4 text-white shadow-sm">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Cetak PDF
                </a>
            </div>
        </div>
    </div>
</div>
@endforeach
@endsection
