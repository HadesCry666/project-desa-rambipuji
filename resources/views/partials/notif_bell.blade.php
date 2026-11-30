@php
    $userRole = (int) (auth()->user()->role ?? session('role') ?? 1);

    if ($userRole === 2) {
        $suratMasukUrl = url('/kepaladusun/suratmasuk');
        $pengaduanUrl  = null;
        $suratStatuses = ['Diajukan'];
        $showPengaduan = false;
        $roleSubtitle  = 'Pengajuan Surat Wilayah Dusun';
    } elseif ($userRole === 3) {
        $suratMasukUrl = url('/sekretarisdesa/suratmasuk');
        $pengaduanUrl  = url('/sekretarisdesa/pengaduan');
        $suratStatuses = ['Disetujui Admin'];
        $showPengaduan = true;
        $roleSubtitle  = 'Validasi Sekretaris Desa & Pengaduan';
    } elseif ($userRole === 4) {
        $suratMasukUrl = url('/kepaladesa/suratmasuk');
        $pengaduanUrl  = url('/kepaladesa/pengaduan');
        $suratStatuses = ['Disetujui Sekretaris Desa'];
        $showPengaduan = true;
        $roleSubtitle  = 'Persetujuan Kepala Desa & Pengaduan';
    } else {
        $suratMasukUrl = url('/admin/suratmasuk');
        $pengaduanUrl  = url('/admin/pengaduan');
        $suratStatuses = ['Diajukan', 'Disetujui Kepala Dusun'];
        $showPengaduan = true;
        $roleSubtitle  = 'Pengajuan Surat & Pengaduan Warga';
    }

    $notifSuratCount = 0;
    $notifPengaduanCount = 0;
    $recentSurat = collect();
    $recentPengaduan = collect();

    try {
        $suratCountQuery = \Illuminate\Support\Facades\DB::table('master_pengajuan')
            ->whereIn('master_pengajuan.status', $suratStatuses);

        $recentSuratQuery = \Illuminate\Support\Facades\DB::table('master_pengajuan')
            ->leftJoin('master_penduduks', 'master_pengajuan.nik', '=', 'master_penduduks.nik')
            ->leftJoin('master_surat', 'master_pengajuan.id_surat', '=', 'master_surat.id_surat')
            ->whereIn('master_pengajuan.status', $suratStatuses);

        // Filter wilayah dusun khusus Kepala Dusun (role 2)
        if ($userRole === 2) {
            $nikKadus = auth()->user()->nik ?? session('nik') ?? null;
            if ($nikKadus) {
                $dusunRow = \Illuminate\Support\Facades\DB::table('master_dusun')
                    ->where('nik', $nikKadus)
                    ->first();
                if ($dusunRow && !empty($dusunRow->nama_dusun)) {
                    $namaDusun = trim($dusunRow->nama_dusun);
                    $cleanDusun = strtolower(trim(preg_replace('/^dusun\s+/i', '', $namaDusun)));
                    $suratCountQuery->leftJoin('master_penduduks as mp_filter', 'master_pengajuan.nik', '=', 'mp_filter.nik')
                        ->leftJoin('master_kartukeluargas as mkk_filter', 'mp_filter.no_kk', '=', 'mkk_filter.no_kk')
                        ->where(function ($q) use ($cleanDusun, $namaDusun) {
                            $q->whereRaw('LOWER(TRIM(mkk_filter.dusun)) = ?', [$cleanDusun])
                              ->orWhere('mkk_filter.dusun', 'LIKE', '%' . $namaDusun . '%');
                        });
                    $recentSuratQuery->leftJoin('master_kartukeluargas as mkk_filter', 'master_penduduks.no_kk', '=', 'mkk_filter.no_kk')
                        ->where(function ($q) use ($cleanDusun, $namaDusun) {
                            $q->whereRaw('LOWER(TRIM(mkk_filter.dusun)) = ?', [$cleanDusun])
                              ->orWhere('mkk_filter.dusun', 'LIKE', '%' . $namaDusun . '%');
                        });
                }
            }
        }

        $notifSuratCount = $suratCountQuery->count();

        $recentSurat = $recentSuratQuery
            ->select(
                'master_pengajuan.id_pengajuan',
                'master_pengajuan.status',
                'master_pengajuan.created_at',
                'master_penduduks.nama_lengkap',
                'master_surat.nama_surat'
            )
            ->orderBy('master_pengajuan.id_pengajuan', 'desc')
            ->limit(4)
            ->get();

        if ($showPengaduan) {
            $notifPengaduanCount = \Illuminate\Support\Facades\DB::table('master_pengaduan')
                ->where(function ($q) {
                    $q->whereNull('feedback')->orWhere('feedback', '');
                })
                ->count();

            $recentPengaduan = \Illuminate\Support\Facades\DB::table('master_pengaduan')
                ->leftJoin('master_penduduks', 'master_pengaduan.nik', '=', 'master_penduduks.nik')
                ->where(function ($q) {
                    $q->whereNull('master_pengaduan.feedback')->orWhere('master_pengaduan.feedback', '');
                })
                ->select(
                    'master_pengaduan.id',
                    'master_pengaduan.kategori',
                    'master_pengaduan.ulasan',
                    'master_pengaduan.created_at',
                    'master_penduduks.nama_lengkap'
                )
                ->orderBy('master_pengaduan.id', 'desc')
                ->limit(3)
                ->get();
        }
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::warning('Navbar notif query error: ' . $e->getMessage());
    }

    $totalNotif = $notifSuratCount + $notifPengaduanCount;
@endphp

<li class="dropdown dropdown-list-toggle mr-3">
  <a href="#" data-toggle="dropdown" class="nav-link nav-link-lg position-relative d-flex align-items-center justify-content-center p-0" id="btnNotifBell" title="Pemberitahuan Masuk" aria-expanded="false" style="width: 40px; height: 40px;">
    <div class="notif-bell-btn">
      <i class="far fa-bell" style="font-size: 1.2rem;"></i>
      @if($totalNotif > 0)
        <span class="notif-badge-counter">
          {{ $totalNotif > 99 ? '99+' : $totalNotif }}
        </span>
      @endif
    </div>
  </a>

  <div class="dropdown-menu dropdown-list dropdown-menu-right notif-dropdown-panel" style="width: 390px; max-width: 94vw; border-radius: 16px; overflow: hidden; padding: 0;">
    {{-- Header Dropdown --}}
    <div class="notif-header px-3 py-3 d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center">
        <div class="notif-icon-circle mr-2 flex-shrink-0">
          <i class="fas fa-bell text-white"></i>
        </div>
        <div>
          <span class="font-weight-bold text-white d-block" style="font-size: 14px; line-height: 1.3;">Notifikasi Masuk</span>
          <small class="d-block" style="font-size: 11px; line-height: 1.2; color: rgba(255,255,255,0.85);">{{ $roleSubtitle }}</small>
        </div>
      </div>
      @if($totalNotif > 0)
        <span class="badge badge-light badge-pill text-primary font-weight-bold px-2 py-1 shadow-sm" style="font-size: 11px;">
          {{ $totalNotif }} Baru
        </span>
      @else
        <span class="badge badge-pill px-2 py-1" style="font-size: 11px; background: rgba(255,255,255,0.2); color: #fff;">
          Semua Dibaca
        </span>
      @endif
    </div>

    {{-- Ringkasan Kategori --}}
    <div class="px-3 pt-3 pb-2 border-bottom" style="background: #ffffff;">
      <div class="form-row">
        <div class="{{ $showPengaduan ? 'col-6' : 'col-12' }}">
          <a href="{{ $suratMasukUrl }}" class="text-decoration-none d-block">
            <div class="notif-summary-card p-2 rounded border d-flex align-items-center {{ $notifSuratCount > 0 ? 'notif-card-primary' : 'bg-light' }}">
              <div class="notif-card-icon mr-2 text-primary flex-shrink-0">
                <i class="fas fa-envelope-open-text" style="font-size: 1.1rem;"></i>
              </div>
              <div style="min-width: 0; flex: 1;">
                <span class="font-weight-bold d-block text-dark text-truncate" style="font-size: 12px; line-height: 1.3;">Surat Masuk</span>
                <span class="badge {{ $notifSuratCount > 0 ? 'badge-primary' : 'badge-secondary' }}" style="font-size: 10px; border-radius: 8px;">
                  {{ $notifSuratCount }} Menunggu
                </span>
              </div>
            </div>
          </a>
        </div>

        @if($showPengaduan)
          <div class="col-6">
            <a href="{{ $pengaduanUrl }}" class="text-decoration-none d-block">
              <div class="notif-summary-card p-2 rounded border d-flex align-items-center {{ $notifPengaduanCount > 0 ? 'notif-card-warning' : 'bg-light' }}">
                <div class="notif-card-icon mr-2 text-warning flex-shrink-0">
                  <i class="fas fa-comment-dots" style="font-size: 1.1rem;"></i>
                </div>
                <div style="min-width: 0; flex: 1;">
                  <span class="font-weight-bold d-block text-dark text-truncate" style="font-size: 12px; line-height: 1.3;">Pengaduan</span>
                  <span class="badge {{ $notifPengaduanCount > 0 ? 'badge-warning text-dark' : 'badge-secondary' }}" style="font-size: 10px; border-radius: 8px;">
                    {{ $notifPengaduanCount }} Baru
                  </span>
                </div>
              </div>
            </a>
          </div>
        @endif
      </div>
    </div>

    {{-- List Rincian Item Terbaru --}}
    <div class="notif-list-container" style="max-height: 290px; overflow-y: auto; background: #fff;">
      @if($totalNotif == 0)
        <div class="text-center py-4 px-3 text-muted">
          <div class="mx-auto mb-2 d-flex align-items-center justify-content-center rounded-circle" style="width: 48px; height: 48px; background: #ecfdf5;">
            <i class="far fa-check-circle text-success" style="font-size: 1.6rem;"></i>
          </div>
          <span class="d-block font-weight-bold text-dark" style="font-size: 13px;">Tidak Ada Notifikasi Baru</span>
          <small style="font-size: 11px;">Semua pengajuan{{ $showPengaduan ? ' dan pengaduan' : '' }} telah diproses.</small>
        </div>
      @else
        @if($recentSurat->count() > 0)
          <div class="px-3 py-1 bg-light border-bottom">
            <span class="text-uppercase font-weight-bold text-muted" style="font-size: 10px; letter-spacing: 0.5px;">Surat Masuk Terbaru</span>
          </div>
          @foreach($recentSurat as $surat)
            @php
                $stLabel = match($surat->status) {
                    'Disetujui Kepala Dusun' => 'Disetujui Kadus',
                    'Disetujui Admin' => 'Disetujui Admin',
                    'Disetujui Sekretaris Desa' => 'Disetujui Sekdes',
                    default => $surat->status,
                };
                $stBadge = match($surat->status) {
                    'Disetujui Kepala Dusun' => 'badge-info',
                    'Disetujui Admin' => 'badge-primary',
                    'Disetujui Sekretaris Desa' => 'badge-success',
                    default => 'badge-warning text-dark',
                };
            @endphp
            <a href="{{ $suratMasukUrl }}" class="dropdown-item px-3 py-3 border-bottom d-flex align-items-start notif-item">
              <div class="notif-item-icon bg-primary text-white rounded-circle mr-3 flex-shrink-0 mt-1">
                <i class="fas fa-file-alt" style="font-size: 13px;"></i>
              </div>
              <div style="min-width: 0; flex: 1;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="font-weight-bold text-dark text-truncate mr-2" style="font-size: 12.5px;">{{ $surat->nama_surat ?? 'Pengajuan Surat' }}</span>
                  <span class="badge {{ $stBadge }} flex-shrink-0" style="font-size: 9.5px;">{{ $stLabel }}</span>
                </div>
                <small class="text-muted text-truncate d-block mb-1" style="font-size: 11.5px; line-height: 1.4;">Pemohon: {{ $surat->nama_lengkap ?? 'Warga' }}</small>
                <div class="d-flex align-items-center mt-2" style="font-size: 10.5px; color: #64748b;">
                  <i class="far fa-clock mr-1"></i>
                  <span>{{ \Carbon\Carbon::parse($surat->created_at)->diffForHumans() }}</span>
                </div>
              </div>
            </a>
          @endforeach
        @endif

        @if($showPengaduan && $recentPengaduan->count() > 0)
          <div class="px-3 py-2 bg-light border-bottom">
            <span class="text-uppercase font-weight-bold text-muted" style="font-size: 10px; letter-spacing: 0.5px;">Pengaduan Baru Belum Ditanggapi</span>
          </div>
          @foreach($recentPengaduan as $aduan)
            <a href="{{ $pengaduanUrl }}" class="dropdown-item px-3 py-3 border-bottom d-flex align-items-start notif-item">
              <div class="notif-item-icon bg-warning text-dark rounded-circle mr-3 flex-shrink-0 mt-1">
                <i class="fas fa-bullhorn" style="font-size: 13px;"></i>
              </div>
              <div style="min-width: 0; flex: 1;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="font-weight-bold text-dark text-truncate mr-2" style="font-size: 12.5px;">{{ $aduan->kategori ?? 'Pengaduan' }}</span>
                  <span class="badge badge-danger flex-shrink-0" style="font-size: 9.5px;">Baru</span>
                </div>
                <small class="text-muted text-truncate d-block mb-1" style="font-size: 11.5px; line-height: 1.4;">"{{ \Illuminate\Support\Str::limit($aduan->ulasan, 42) }}"</small>
                <div class="d-flex align-items-center mt-2" style="font-size: 10.5px; color: #64748b;">
                  <i class="far fa-clock mr-1"></i>
                  <span>{{ \Carbon\Carbon::parse($aduan->created_at)->diffForHumans() }}</span>
                </div>
              </div>
            </a>
          @endforeach
        @endif
      @endif
    </div>

    {{-- Footer Dropdown --}}
    <div class="p-2 border-top bg-light text-center d-flex justify-content-around">
      <a href="{{ $suratMasukUrl }}" class="btn btn-sm btn-primary px-3 py-1 shadow-sm" style="font-size: 11px; border-radius: 8px;">
        <i class="fas fa-envelope mr-1"></i> Buka Surat Masuk
      </a>
      @if($showPengaduan)
        <a href="{{ $pengaduanUrl }}" class="btn btn-sm btn-outline-secondary px-3 py-1" style="font-size: 11px; border-radius: 8px; background: #fff;">
          <i class="fas fa-comments mr-1 text-warning"></i> Buka Pengaduan
        </a>
      @endif
    </div>
  </div>
</li>

<style>
  .notif-bell-btn {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #f1f5f9;
    color: #334155;
    position: relative;
    transition: all 0.2s ease;
  }
  .notif-bell-btn:hover {
    background-color: #e0f2fe;
    color: #0057A6;
  }
  .notif-badge-counter {
    position: absolute;
    top: -2px;
    right: -3px;
    background: #ef4444;
    color: #ffffff;
    font-size: 10px;
    font-weight: 700;
    min-width: 18px;
    height: 18px;
    border-radius: 9px;
    padding: 0 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid #ffffff;
    box-shadow: 0 2px 6px rgba(239, 68, 68, 0.4);
    animation: notifPulse 2s infinite;
  }
  @keyframes notifPulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.12); }
    100% { transform: scale(1); }
  }
  .notif-dropdown-panel {
    box-shadow: 0 14px 36px rgba(15, 23, 42, 0.14) !important;
    border: 1px solid #e2e8f0 !important;
  }
  .notif-header {
    background: linear-gradient(135deg, #0057A6 0%, #0284c7 100%);
  }
  .notif-icon-circle {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
  }
  .notif-card-primary {
    background-color: #eff6ff !important;
    border-color: #93c5fd !important;
  }
  .notif-card-warning {
    background-color: #fffbeb !important;
    border-color: #fcd34d !important;
  }
  .notif-dropdown-panel .dropdown-item:active,
  .notif-dropdown-panel .dropdown-item:focus {
    background-color: #f1f5f9 !important;
    color: inherit !important;
  }
  .notif-summary-card {
    transition: all 0.15s ease;
    cursor: pointer;
  }
  .notif-summary-card:hover {
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.06);
  }
  .notif-item {
    transition: background 0.15s ease;
    white-space: normal !important;
    line-height: 1.4 !important;
  }
  .notif-item:hover {
    background-color: #f8fafc !important;
  }
  .notif-item-icon {
    width: 34px;
    height: 34px;
    display: flex;
    align-items: center;
    justify-content: center;
  }
</style>
