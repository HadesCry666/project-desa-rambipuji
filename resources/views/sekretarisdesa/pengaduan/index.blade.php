@extends('admin.layout.main')

@section('title', 'Monitoring Pengaduan — Sekretaris Desa')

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
    .readonly-badge { background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0; padding: 4px 12px; border-radius: 20px; font-size: 0.72rem; font-weight: 600; }
</style>
@endpush

@section('content')
<section class="section">
    <div class="section-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold text-dark mb-1">Monitoring Pengaduan Masyarakat</h1>
            <p class="text-muted small mb-0">
                Pantau laporan dan aspirasi warga desa.
                <span class="readonly-badge ms-2">Mode :<i class="bi bi-eye-fill me-1" style="margin-left: 4px; margin-right: 2px;" ></i> Hanya Lihat</span>
            </p>
        </div>
    </div>
    <div class="alert alert-info border-0 rounded-3 mt-3 py-2 px-4 small" style="border-radius: 14px">
        <i class="bi bi-info-circle-fill me-2"></i>
        <strong>Sekretaris Desa</strong> hanya dapat memantau pengaduan dan melihat feedback dari Admin Desa. Untuk memberikan tanggapan, silahkan hubungi Admin Desa.
    </div>

    <div class="section-body">
        <div class="card card-modern">
            <div class="card-header bg-white py-3 border-bottom-0 d-flex justify-content-between align-items-center">
                <h4 class="fw-bold text-dark m-0">Daftar Laporan Pengaduan</h4>
                <form class="d-flex" action="{{ route('sekdes.pengaduan.index') }}" method="get">
                    <input class="form-control me-2" type="search" name="katakunci" value="{{ Request::get('katakunci') }}" placeholder="Cari NIK / Pelapor / Kategori">
                    <button class="btn btn-primary btn-rounded px-4">Cari</button>
                </form>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-modern w-100">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 50px;">No</th>
                                <th>Nama Pelapor</th>
                                <th>Kategori</th>
                                <th>Ulasan / Laporan</th>
                                <th>Feedback Admin</th>
                                <th class="text-center" style="width: 120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pengaduan as $row)
                            <tr>
                                <td class="text-center fw-bold text-muted">{{ $loop->iteration }}</td>
                                <td>
                                    <strong class="d-block text-dark">{{ $row->penduduk->nama_lengkap ?? 'Warga' }}</strong>
                                    <small class="text-muted"><code>{{ $row->nik }}</code></small>
                                </td>
                                <td><span class="badge bg-primary-subtle text-primary border border-primary fw-medium px-3 py-1 rounded-pill">{{ $row->kategori }}</span></td>
                                <td class="small" style="max-width: 280px;">
                                    <span class="text-secondary" title="{{ $row->ulasan }}">{{ Str::limit($row->ulasan, 70) }}</span>
                                </td>
                                <td>
                                    @if($row->feedback)
                                        <div class="d-flex align-items-center text-success small fw-semibold">
                                            <i class="bi bi-check-circle-fill me-1 flex-shrink-0"></i>
                                            <span class="text-truncate" style="max-width: 220px;" title="{{ $row->feedback }}">{{ $row->feedback }}</span>
                                        </div>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning border border-warning fw-normal px-2 py-1 rounded-pill">
                                            <i class="bi bi-clock me-1"></i> Belum Ditanggapi
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-info btn-rounded px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalDetailPengaduanSekdes-{{ $row->id }}" title="Lihat Detail Pengaduan">
                                        <i class="bi bi-eye-fill me-1"></i> Detail
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada data laporan pengaduan masyarakat.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $pengaduan->links() }}
                </div>
            </div>
        </div>

    </div>
</section>

{{-- ========================================= --}}
{{-- MODAL DETAIL PENGADUAN DI LUAR SECTION --}}
{{-- ========================================= --}}
@foreach($pengaduan as $row)
<div class="modal fade" id="modalDetailPengaduanSekdes-{{ $row->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Detail Pengaduan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-4">
                {{-- BARIS 1: Informasi Pemohon & Informasi Pengaduan Sejajar --}}
                <div class="row g-3 mb-3">
                    <!-- 1. Informasi Pemohon (Kiri) -->
                    <div class="col-12 col-md-6">
                        <div class="card border-0 shadow-sm rounded-3 p-3 h-100">
                            <h6 class="fw-bold border-bottom pb-2 mb-3">
                                Informasi Pemohon
                            </h6>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Nama Lengkap</span>
                                <strong>{{ $row->penduduk->nama_lengkap ?? 'Warga' }}</strong>
                            </div>
                            <div>
                                <span class="text-muted small d-block">NIK</span>
                                <code>{{ $row->nik }}</code>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Informasi Pengaduan (Kanan) -->
                    <div class="col-12 col-md-6">
                        <div class="card border-0 shadow-sm rounded-3 p-3 h-100">
                            <h6 class="fw-bold border-bottom pb-2 mb-3">
                                Informasi Pengaduan
                            </h6>
                            <div class="mb-2">
                                <span class="text-muted small d-block mb-1">Kategori</span>
                                <span class="badge bg-primary">{{ $row->kategori ?? 'Umum' }}</span>
                            </div>
                            <div>
                                <span class="text-muted small d-block">Tanggal Pengaduan</span>
                                <span class="fw-medium">
                                    @if (!empty($row->created_at))
                                        {{ \Carbon\Carbon::parse($row->created_at)->locale('id')->translatedFormat('d F Y') }}
                                    @elseif (!empty($row->updated_at))
                                        {{ \Carbon\Carbon::parse($row->updated_at)->locale('id')->translatedFormat('d F Y') }}
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- BARIS 2: Isi Aduan / Pengaduan --}}
                <div class="card border-0 shadow-sm rounded-3 p-3 mb-3">
                    <h6 class="fw-bold border-bottom pb-2 mb-3">
                        Isi Pengaduan
                    </h6>
                    <div class="p-3 bg-light rounded-3 text-dark" style="line-height: 1.6; white-space: pre-wrap;">{{ $row->ulasan }}</div>
                </div>

                {{-- BARIS 3: Lampiran Foto (jika ada) --}}
                @php
                    $fotoUrl = null;
                    $fileName = null;
                    $fileSize = null;
                    if (!empty($row->foto1)) {
                        $cleanPath = ltrim($row->foto1, '/');
                        if (str_starts_with($cleanPath, 'storage/')) {
                            $fotoUrl = asset($cleanPath);
                            $fullDisk = public_path($cleanPath);
                        } else {
                            $fotoUrl = asset('storage/' . $cleanPath);
                            $fullDisk = storage_path('app/public/' . $cleanPath);
                        }
                        $fileName = basename($row->foto1);
                        $fileSize = file_exists($fullDisk) ? round(filesize($fullDisk) / 1024, 1) . ' KB' : null;
                    }
                @endphp

                @if($fotoUrl)
                <div class="card border-0 shadow-sm rounded-3 p-3 mb-3">
                    <h6 class="fw-bold border-bottom pb-2 mb-3">
                        Lampiran Foto
                    </h6>
                    <div class="row g-3">
                        <div class="col-12 col-sm-6 col-md-4">
                            <div class="card border rounded-3 overflow-hidden shadow-sm">
                                <!-- Thumbnail 16:9 seperti surat masuk -->
                                <div class="ratio ratio-16x9 bg-light border-bottom position-relative" style="aspect-ratio: 16/9;">
                                    <img src="{{ $fotoUrl }}" 
                                         class="w-100 h-100 position-absolute top-0 start-0" 
                                         style="object-fit: cover;" 
                                         alt="Foto Lampiran" 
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
                                    <a href="{{ $fotoUrl }}" target="_blank" class="btn btn-sm btn-outline-primary w-100 py-1" style="font-size: 0.8rem;">
                                        Lihat
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                {{-- BARIS 4: Tanggapan Desa (jika ada) --}}
                @if(!empty($row->feedback))
                <div class="card border-0 shadow-sm rounded-3 p-3">
                    <h6 class="fw-bold border-bottom pb-2 mb-3 text-success">
                        Tanggapan Desa
                    </h6>
                    <div class="p-3 bg-light rounded-3 text-dark border-start border-success border-3" style="line-height: 1.6;">
                        {{ $row->feedback }}
                    </div>
                </div>
                @endif
            </div>

            <div class="modal-footer bg-white py-3 px-4">
                <button type="button" class="btn btn-secondary btn-rounded px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endforeach
@endsection
