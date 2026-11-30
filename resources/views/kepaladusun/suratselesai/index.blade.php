@extends('admin.layout.main')
@section('title', 'Surat Selesai — Kepala Dusun')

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
.table-modern tbody tr:hover{background:#f0fff4!important}
.table-modern tbody td{padding:13px 16px!important;vertical-align:middle!important;border-top:1px solid #f1f5f9!important;font-size:.875rem!important}
.btn-rounded{border-radius:30px!important}
.badge-selesai { background: #dcfce7; 
    color: #15803d; 
    border: 1px solid #bbf7d0;font-weight:600;padding:5px 12px;border-radius:20px;font-size:.78rem }
</style>
@endpush

@section('content')
<section class="section">
    <div class="section-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="fw-bold text-dark mb-1">Surat Selesai — Kepala Dusun</h1>
        <p class="text-muted small mb-0">
            Arsip surat yang telah selesai diproses dan disahkan Kepala Desa.
        </p>
    </div>
</div>

    <div class="section-body">
        <div class="card card-modern">
            <div class="card-header bg-white py-3 border-bottom-0 d-flex justify-content-between align-items-center">
                <h4 class="fw-bold text-dark m-0">Arsip Surat Selesai</h4>
                <form class="d-flex" action="{{ route('kadus.suratselesai.index') }}" method="get">
                    <input class="form-control me-2" type="search" name="katakunci" value="{{ Request::get('katakunci') }}" placeholder="Cari NIK / Nama / Surat">
                    <button class="btn btn-primary btn-rounded px-4">Cari</button>
                </form>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-modern w-100" id="tableSuratSelesaiKadus">
                        <thead>
                            <tr>
                                <th class="text-center" style="width:50px">No</th>
                                <th>Nama Pemohon</th>
                                <th class="text-center">Jenis Surat</th>
                                <th class="text-center">Tanggal Disahkan</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Download PDF</th>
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
                                </td>
                                <td class="text-center"><span class="badge bg-light text-dark border fw-medium">{{ $r->nama_surat }}</span></td>
                                <td class="text-muted text-center">{{ $r->updated_at ?? $r->created_at }}</td>
                                <td class="text-center">
                                    @if($r->status === 'Selesai')
                                        <span class="badge-selesai" style="background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;">Selesai</span>
                                    @elseif($r->status === 'Disetujui Kepala Dusun')
                                        <span class="badge-selesai" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;">Disetujui Kadus</span>
                                    @else
                                        <span class="badge-selesai">{{ $r->status }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-info btn-rounded px-2 me-1" data-bs-toggle="modal" data-bs-target="#modalDetailKadusSelesai{{ $r->id_pengajuan }}" title="Lihat Detail"><i class="bi bi-eye-fill"></i></button>
                                    @if(!empty($r->file_pdf) && $r->file_pdf !== '-')
                                        <a href="{{ route('suratselesai.cetak', $r->id_pengajuan) }}" class="btn btn-sm btn-danger btn-rounded px-3">
                                            <i class="bi bi-filetype-pdf me-1"></i>Unduh PDF
                                        </a>
                                    @else
                                        <span class="badge bg-secondary">PDF Belum Dibuat</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Belum ada surat yang berstatus Selesai.</td>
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

{{-- Modal detail berada di luar ancestor table-responsive agar backdrop dan dialog tidak terpotong. --}}
@foreach($datapengajuan as $r)
                <div class="modal fade" id="modalDetailKadusSelesai{{ $r->id_pengajuan }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title fw-bold">Detail Pengajuan</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="row g-3 mb-3">
                                    <div class="col-12 col-md-6">
                                        <div class="card border-0 shadow-sm rounded-3 p-3 h-100">
                                            <h6 class="fw-bold border-bottom pb-2 mb-3">Informasi Pemohon</h6>
                                            <div class="mb-2">
                                                <span class="text-muted small d-block">Nama Lengkap</span>
                                                <strong>{{ $r->nama_lengkap }}</strong>
                                            </div>
                                            <div class="mb-2">
                                                <span class="text-muted small d-block">NIK</span>
                                                <code>{{ $r->nik }}</code>
                                            </div>
                                            <div>
                                                <span class="text-muted small d-block">Alamat</span>
                                                <span>{{ $r->alamat }}, RT {{ $r->rt }} / RW {{ $r->rw }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="card border-0 shadow-sm rounded-3 p-3 h-100">
                                            <h6 class="fw-bold border-bottom pb-2 mb-3">Informasi Surat</h6>
                                            <div class="mb-2">
                                                <span class="text-muted small d-block mb-2">Jenis Surat</span>
                                                <span class="badge bg-primary">{{ $r->nama_surat }}</span>
                                            </div>
                                            <hr class="my-3">
                                            @include('partials.surat.nomor-info', ['pengajuan' => $r])
                                            @if(!empty($r->keperluan))
                                            <div class="mt-2">
                                                <span class="text-muted small d-block">Keperluan</span>
                                                <span class="fw-medium">{{ $r->keperluan }}</span>
                                            </div>
                                            @endif
                                            @if(!empty($r->keterangan_admin))
                                            <div class="mt-2">
                                                <span class="text-muted small d-block">Keterangan Admin</span>
                                                <span>{{ $r->keterangan_admin }}</span>
                                            </div>
                                            @endif
                                            <div class="mt-3">
                                                <span class="text-muted small d-block">Tanggal Pengajuan</span>
                                                <span class="fw-medium">{{ \Carbon\Carbon::parse($r->created_at)->locale('id')->translatedFormat('d F Y') }}</span>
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
                                                    <div class="card border rounded-3 overflow-hidden shadow-sm h-100">
                                                        <!-- Thumbnail 16:9 -->
                                                        <a href="{{ asset($r->$foto) }}" target="_blank" class="d-block ratio ratio-16x9 bg-light border-bottom position-relative" style="aspect-ratio: 16/9;">
                                                            <img src="{{ asset($r->$foto) }}" 
                                                                 class="w-100 h-100 position-absolute top-0 start-0" 
                                                                 style="object-fit: cover;" 
                                                                 alt="Lampiran {{ $f }}" 
                                                                 onerror="this.onerror=null;this.parentElement.innerHTML='<div class=\'d-flex align-items-center justify-content-center h-100 text-muted\'><i class=\'bi bi-file-earmark-image fs-1\'></i></div>';">
                                                        </a>
                                                        
                                                        <!-- Body Kartu -->
                                                        <div class="p-2 d-flex flex-column justify-content-between flex-grow-1">
                                                            <div class="mb-2">
                                                                <small class="fw-bold text-truncate d-block text-dark" title="{{ $fileName }}">
                                                                    {{ $fileName }}
                                                                </small>
                                                                @if($fileSize)
                                                                    <small class="text-muted d-block" style="font-size: 0.75rem;">({{ $fileSize }})</small>
                                                                @endif
                                                            </div>
                                                            <a href="{{ asset($r->$foto) }}" target="_blank" class="btn btn-sm btn-outline-primary w-100 py-1" style="font-size: 0.8rem;">
                                                                <i class="bi bi-eye me-1"></i>Lihat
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
                            </div>
                        </div>
                    </div>
                </div>
@endforeach

@push('scripts')
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>$(document).ready(function(){$('#tableSuratSelesaiKadus').DataTable({language:{url:'https://cdn.datatables.net/plug-ins/1.13.6/i18n/id.json'},pageLength:10,responsive:true,columnDefs:[{orderable:false,targets:[6]}]});});</script>
@endpush
@endsection
