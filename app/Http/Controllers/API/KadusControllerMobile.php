<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\master_pengajuan;
use App\Models\master_dusun;
use App\Models\View_data_pengajuan;
use App\Services\SuratApprovalService;
use App\Services\SuratApprovalException;
use App\Services\FcmService;
use App\Services\SuratNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class KadusControllerMobile extends Controller
{
    /**
     * Helper untuk mendapatkan nama dusun milik Kadus yang login.
     */
    private function getNamaDusunKadus($nikKadus)
    {
        if (!$nikKadus) return null;

        // 1. Cari dari master_dusun (by nik)
        $dusun = DB::table('master_dusun')->where('nik', $nikKadus)->first();
        if ($dusun && !empty($dusun->nama_dusun)) {
            return trim($dusun->nama_dusun);
        }

        // 1b. Try alternative column nik_kadus if exists in master_dusun
        try {
            $dusunAlt = DB::table('master_dusun')->where('nik_kadus', $nikKadus)->first();
            if ($dusunAlt && !empty($dusunAlt->nama_dusun)) {
                return trim($dusunAlt->nama_dusun);
            }
        } catch (\Exception $e) {
            // Ignore missing column
        }

        // 2. Fallback: Cari dari master_penduduks -> master_kartukeluargas
        $penduduk = DB::table('master_penduduks')
            ->leftJoin('master_kartukeluargas', 'master_penduduks.no_kk', '=', 'master_kartukeluargas.no_kk')
            ->where('master_penduduks.nik', $nikKadus)
            ->select('master_kartukeluargas.dusun')
            ->first();

        if ($penduduk && !empty($penduduk->dusun)) {
            return trim($penduduk->dusun);
        }

        return null;
    }

    /**
     * Dashboard Statistics untuk Kepala Dusun di Mobile (Ditingkatkan dengan filter Dusun Kadus).
     */
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $nikKadus = $user ? $user->nik : null;
        $namaDusun = $this->getNamaDusunKadus($nikKadus);

        $query = View_data_pengajuan::query();
        if (!empty($namaDusun)) {
            $cleanDusun = trim(preg_replace('/^dusun\s+/i', '', trim($namaDusun)));
            $query->where(function ($q) use ($cleanDusun, $namaDusun) {
                $q->whereRaw('LOWER(TRIM(dusun)) = ?', [strtolower(trim($namaDusun))])
                  ->orWhereRaw('LOWER(TRIM(dusun)) = ?', [strtolower($cleanDusun)])
                  ->orWhere('dusun', 'LIKE', '%' . $cleanDusun . '%');
            });
        }

        $suratMasukCount = (clone $query)->where('status', 'Diajukan')->count();
        $diprosesCount   = (clone $query)->whereIn('status', [
            'Disetujui Kepala Dusun',
            'Disetujui Admin',
            'Disetujui Sekretaris Desa',
        ])->count();
        $selesaiCount    = (clone $query)->where('status', 'Selesai')->count();
        $ditolakCount    = (clone $query)->where('status', 'Ditolak')->count();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'surat_masuk' => $suratMasukCount,
                'diproses'    => $diprosesCount,
                'selesai'     => $selesaiCount,
                'ditolak'     => $ditolakCount,
            ],
        ]);
    }

    /**
     * Ambil daftar No. Kartu Keluarga (KK) pada dusun Kadus yang login.
     */
    public function getKartuKeluarga(Request $request)
    {
        $user = $request->user();
        $nikKadus = $user ? $user->nik : null;
        $namaDusun = $this->getNamaDusunKadus($nikKadus);

        $query = DB::table('master_kartukeluargas as kk')
            ->leftJoin('master_penduduks as p', function ($join) {
                $join->on('p.no_kk', '=', 'kk.no_kk')
                    ->where('p.status_keluarga', 'LIKE', '%KEPALA%');
            })
            ->select('kk.no_kk', 'p.nama_lengkap AS kepala_keluarga', 'kk.alamat', 'kk.rt', 'kk.rw', 'kk.dusun')
            ->orderBy('kk.no_kk', 'asc');

        if (!empty($namaDusun)) {
            $cleanDusun = trim(preg_replace('/^dusun\s+/i', '', trim($namaDusun)));
            $query->where(function ($q) use ($cleanDusun, $namaDusun) {
                $q->whereRaw('LOWER(TRIM(kk.dusun)) = ?', [strtolower(trim($namaDusun))])
                  ->orWhereRaw('LOWER(TRIM(kk.dusun)) = ?', [strtolower($cleanDusun)])
                  ->orWhere('kk.dusun', 'LIKE', '%' . $cleanDusun . '%');
            });
        } else {
            $query->whereRaw('1 = 0');
        }

        return response()->json([
            'status' => 'success',
            'data'   => $query->get(),
        ]);
    }

    /**
     * Ambil daftar anggota keluarga berdasarkan No. KK.
     * KK di luar dusun Kadus yang login ditolak.
     */
    public function getAnggotaKeluarga(Request $request, $no_kk)
    {
        $user = $request->user();
        $nikKadus = $user ? $user->nik : null;
        $namaDusun = $this->getNamaDusunKadus($nikKadus);

        $kk = DB::table('master_kartukeluargas')->where('no_kk', $no_kk)->first();
        if (!$kk) {
            return response()->json(['status' => 'error', 'message' => 'Nomor KK tidak ditemukan.'], 404);
        }
        if (!empty($kk->dusun) && !empty($namaDusun)
            && !SuratNumberService::dusunMatch($kk->dusun, $namaDusun)) {
            return response()->json(['status' => 'error', 'message' => 'Data KK bukan dari dusun Anda.'], 403);
        }

        $anggota = DB::table('master_penduduks')
            ->where('no_kk', $no_kk)
            ->select('nik', 'nama_lengkap', 'jenis_kelamin', 'status_keluarga')
            ->get();

        return response()->json([
            'status' => 'success',
            'no_kk'  => $no_kk,
            'data'   => $anggota,
        ]);
    }

    /**
     * Ambil semua penduduk yang berada di dusun Kadus yang sedang login.
     * Join dengan master_kartukeluargas untuk mendapat dusun, lalu filter sesuai dusun Kadus.
     */
    public function getAllPenduduk(Request $request)
    {
        $user     = $request->user();
        $nikKadus = $user ? $user->nik : null;
        $namaDusun = $this->getNamaDusunKadus($nikKadus);

        $cleanDusun = null;
        if (!empty($namaDusun)) {
            $cleanDusun = trim(preg_replace('/^dusun\s+/i', '', trim($namaDusun)));
        }

        $query = DB::table('master_penduduks')
            ->leftJoin('master_kartukeluargas', 'master_penduduks.no_kk', '=', 'master_kartukeluargas.no_kk')
            ->select(
                'master_penduduks.nik',
                'master_penduduks.nama_lengkap',
                'master_penduduks.jenis_kelamin',
                'master_penduduks.status_keluarga',
                'master_kartukeluargas.dusun',
                'master_kartukeluargas.rt',
                'master_kartukeluargas.rw'
            )
            ->orderBy('master_penduduks.nama_lengkap', 'asc');

        if (!empty($cleanDusun)) {
            $query->where(function ($q) use ($cleanDusun, $namaDusun) {
                $q->whereRaw('LOWER(TRIM(master_kartukeluargas.dusun)) = ?', [strtolower(trim($namaDusun))])
                  ->orWhereRaw('LOWER(TRIM(master_kartukeluargas.dusun)) = ?', [strtolower($cleanDusun)])
                  ->orWhere('master_kartukeluargas.dusun', 'LIKE', '%' . $cleanDusun . '%');
            });
        } else {
            // Identitas dusun tidak diketahui: jangan kembalikan siapa pun.
            $query->whereRaw('1 = 0');
        }

        $penduduk = $query->get();

        // TIDAK ada fallback ke seluruh penduduk: data wajib dibatasi
        // dusun Kadus yang login agar tidak dapat dibypass.

        return response()->json([
            'status'     => 'success',
            'dusun'      => $namaDusun ?? 'Semua Dusun',
            'total'      => $penduduk->count(),
            'data'       => $penduduk,
        ]);
    }

    /**
     * Kepala Dusun membuat pengajuan surat atas nama warga (Sama persis seperti Web).
     * Status pengajuan LANGSUNG menjadi 'Disetujui Kepala Dusun' -> masuk ke antrian Admin Desa.
     * Nomor registrasi otomatis digenerate backend secara atomic menggunakan SuratNumberService.
     */
    public function storePengajuan(Request $request)
    {
        // 1. Dapatkan Kepala Dusun yang sedang login
        $user = $request->user();
        $nikKadus = $user ? $user->nik : null;
        $dusunKadus = master_dusun::where('nik', $nikKadus)->first();
        if (!$dusunKadus) {
            $namaDusun = $this->getNamaDusunKadus($nikKadus);
            if ($namaDusun) {
                $dusunKadus = master_dusun::where('nama_dusun', $namaDusun)->first();
            }
        }

        if (!$dusunKadus) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Data dusun Kepala Dusun tidak ditemukan.',
            ], 403);
        }

        // Support baik 'keperluan' (standar web) maupun 'keterangan' (form mobile)
        $keperluan = trim((string) ($request->input('keperluan') ?? $request->input('keterangan')));
        if ($keperluan !== '') {
            $request->merge(['keperluan' => $keperluan]);
        }

        try {
            $request->validate([
                'no_registrasi'    => 'nullable|string|max:100',
                'nik'              => 'required|string|size:16|exists:master_penduduks,nik',
                'id_surat'         => 'required|string|exists:master_surat,id_surat',
                'keperluan'        => 'required|string|max:500',
                'tanggal_diajukan' => 'nullable|date',
                'foto'             => 'nullable|array|max:9',
                'foto.*'           => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto1'            => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto2'            => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto3'            => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto4'            => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto5'            => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto6'            => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto7'            => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto8'            => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
            ], [
                'nik.required'       => 'Warga wajib dipilih.',
                'nik.exists'         => 'NIK warga tidak valid atau tidak terdaftar.',
                'id_surat.required'  => 'Jenis surat wajib dipilih.',
                'keperluan.required' => 'Keperluan surat wajib diisi.',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => collect($e->errors())->flatten()->first(),
                'errors'  => $e->errors(),
            ], 422);
        }

        // Validasi backend: NIK harus dari dusun Kasun yang login (persis seperti Web)
        $wargaDusun = SuratNumberService::kkDusunForNik($request->nik);
        if (!empty($wargaDusun) && !SuratNumberService::dusunMatch($wargaDusun, $dusunKadus->nama_dusun)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Penduduk yang dipilih bukan warga ' . $dusunKadus->nama_dusun . '.',
            ], 422);
        }

        // 2-digit nomor dusun sesuai pemetaan resmi dusun pemohon
        $nomorDusun = SuratNumberService::dusunCodeForWargaNik($request->nik)
            ?? SuratNumberService::getKodeDusunByName($dusunKadus->nama_dusun)
            ?? str_pad((string) $dusunKadus->id_dusun, 2, '0', STR_PAD_LEFT);

        // Generate nomor registrasi otomatis menggunakan SuratNumberService + retry anti-collision
        try {
            $noRegistrasi = SuratApprovalService::withDuplicateRetry(
                fn () => SuratNumberService::allocateNoRegistrasi($nomorDusun)
            );
        } catch (\Throwable $e) {
            Log::error('Gagal membuat nomor registrasi di storePengajuan', ['error' => $e->getMessage()]);

            // Fallback aman: hitung langsung dari data MAX yang ada di DB
            try {
                $maxNum = SuratNumberService::maxRegistrasi((int) date('Y'), (int) date('n'));
                $noRegistrasi = SuratNumberService::formatRegistrasi($maxNum + 1, $nomorDusun);
            } catch (\Throwable $errFallback) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Gagal membuat nomor registrasi: ' . $e->getMessage(),
                ], 500);
            }
        }

        // Kumpulkan file dari kedua format: array 'foto' (web) & individual 'foto1..8' (mobile)
        $uploadedFiles = [];
        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $file) {
                if ($file && $file->isValid()) {
                    $uploadedFiles[] = $file;
                }
            }
        }
        for ($i = 1; $i <= 8; $i++) {
            $file = $request->file('foto' . $i);
            if ($file && $file->isValid()) {
                $uploadedFiles[] = $file;
            }
        }

        // Deduplikasi file berdasarkan hash konten file untuk mencegah duplikasi
        $fotoPaths = [];
        for ($i = 1; $i <= 8; $i++) {
            $fotoPaths['foto' . $i] = null;
        }

        $savedHashes = [];
        $slotIndex = 1;
        foreach ($uploadedFiles as $file) {
            if ($slotIndex > 8) break;
            $hash = @md5_file($file->getRealPath());
            if ($hash && in_array($hash, $savedHashes, true)) {
                continue; // Lewati duplikat file yang sama
            }
            if ($hash) {
                $savedHashes[] = $hash;
            }
            $filename = 'foto' . $slotIndex . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('pengajuan_kadus', $filename, 'public');
            $fotoPaths['foto' . $slotIndex] = 'storage/' . $path;
            $slotIndex++;
        }

        $tanggalDiajukan = $request->input('tanggal_diajukan') ?? Carbon::now()->toDateString();

        // Simpan data pengajuan dengan status LANGSUNG 'Disetujui Kepala Dusun' (persis seperti Web)
        $pengajuan = master_pengajuan::create([
            'id_surat'         => $request->id_surat,
            'nik'              => $request->nik,
            'no_registrasi'    => $noRegistrasi,
            'keperluan'        => $keperluan,
            'tanggal_diajukan' => $tanggalDiajukan,
            'status'           => 'Disetujui Kepala Dusun', // Direct approval by Kadus (sama seperti Web)
            'foto1'            => $fotoPaths['foto1'],
            'foto2'            => $fotoPaths['foto2'],
            'foto3'            => $fotoPaths['foto3'],
            'foto4'            => $fotoPaths['foto4'],
            'foto5'            => $fotoPaths['foto5'],
            'foto6'            => $fotoPaths['foto6'],
            'foto7'            => $fotoPaths['foto7'],
            'foto8'            => $fotoPaths['foto8'],
            'file_pdf'         => '-',
        ]);

        return response()->json([
            'status'        => 'success',
            'message'       => 'Pengajuan surat berhasil dibuat dan langsung masuk ke antrian Admin Desa. Nomor registrasi: ' . $noRegistrasi,
            'id_pengajuan'  => $pengajuan->id_pengajuan,
            'no_registrasi' => $noRegistrasi,
            'data'          => $pengajuan,
        ], 201);
    }

    /**
     * Tampilkan daftar Surat Masuk berstatus 'Diajukan' untuk Kepala Dusun di Mobile (Ditingkatkan dengan filter Dusun Kadus).
    /**
     * Format URL foto pengajuan agar tidak ada double storage dan valid untuk mobile.
     */
    public static function formatFotoUrl($val)
    {
        if (!$val || $val === '-' || $val === 'null' || $val === 'default.jpg') {
            return null;
        }
        if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://')) {
            return preg_replace('#(?<!:)/storage/storage/#', '/storage/', $val);
        }
        $clean = ltrim($val, '/');
        while (str_starts_with($clean, 'storage/storage/')) {
            $clean = substr($clean, 8);
        }
        if (str_starts_with($clean, 'storage/')) {
            return asset($clean);
        }
        return asset('storage/' . $clean);
    }

    /**
     * Tampilkan daftar Surat Masuk untuk Kepala Dusun di Mobile (Ditingkatkan dengan filter Dusun Kadus).
     */
    public function suratmasuk(Request $request)
    {
        $user = $request->user();
        $nikKadus = $user ? $user->nik : null;
        $namaDusun = $this->getNamaDusunKadus($nikKadus);

        $query = View_data_pengajuan::query();
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if (!empty($namaDusun)) {
            $cleanDusun = strtolower(trim($namaDusun));
            $query->where(function ($q) use ($cleanDusun, $namaDusun) {
                $q->whereRaw('LOWER(TRIM(dusun)) = ?', [$cleanDusun])
                  ->orWhere('dusun', 'LIKE', '%' . $namaDusun . '%');
            });
        } else {
            $query->whereRaw('1 = 0');
        }

        $data = $query->orderBy('id_pengajuan', 'desc')->get();

        // Ambil data asli dari master_pengajuan untuk nomor_surat_keluar, no_registrasi, dan file_pdf
        $ids = $data->pluck('id_pengajuan')->filter()->all();
        $masterData = DB::table('master_pengajuan')
            ->whereIn('id_pengajuan', $ids)
            ->get()
            ->keyBy('id_pengajuan');

        // Transformasi URL foto dan lampiran file PDF agar siap dipakai oleh Flutter
        $data->transform(function ($item) use ($masterData) {
            $master = $masterData->get($item->id_pengajuan);
            if ($master) {
                $item->nomor_surat_keluar = $master->nomor_surat_keluar ?? null;
                $item->no_registrasi       = $master->no_registrasi ?? null;
                $item->file_pdf           = $master->file_pdf ?? null;
                $item->keterangan_admin   = $master->keterangan_admin ?? ($item->keterangan_admin ?? null);
                if (!empty($master->file_pdf) && $master->file_pdf !== '-') {
                    $item->file_pdf_url   = asset('storage/generatesurat/' . basename($master->file_pdf));
                } else {
                    $item->file_pdf_url   = null;
                }
            } else {
                $item->nomor_surat_keluar = null;
                $item->no_registrasi       = null;
                $item->file_pdf           = null;
                $item->file_pdf_url       = null;
                $item->keterangan_admin   = $item->keterangan_admin ?? null;
            }

            $fotos = [];
            $seenHashes = [];
            for ($i = 1; $i <= 8; $i++) {
                $key = 'foto' . $i;
                $formatted = self::formatFotoUrl($item->$key);
                if (!empty($formatted)) {
                    $localPath = public_path(ltrim(parse_url($formatted, PHP_URL_PATH), '/'));
                    $hash = file_exists($localPath) ? @md5_file($localPath) : $formatted;
                    if (!in_array($hash, $seenHashes, true)) {
                        $seenHashes[] = $hash;
                        $fotos[] = $formatted;
                        $item->$key = $formatted;
                    } else {
                        $item->$key = null;
                    }
                } else {
                    $item->$key = null;
                }
            }
            $item->fotos = $fotos;
            return $item;
        });

        return response()->json([
            'status' => 'success',
            'total'  => $data->count(),
            'data'   => $data,
        ]);
    }

    /**
     * Kadus Setujui Surat dari Mobile -> ubah status ke 'Disetujui Kepala Dusun'.
     * Nomor registrasi digenerate backend (atomic, satu service dengan Web).
     */
    public function setuju(Request $request, $id)
    {
        try {
            $pengajuan = SuratApprovalService::withDuplicateRetry(
                fn () => SuratApprovalService::kadusSetuju((int) $id, $request->user()->nik ?? null)
            );
        } catch (SuratApprovalException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('KadusControllerMobile::setuju error', ['error' => $e->getMessage()]);
            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan sistem saat menyetujui surat.',
            ], 500);
        }

        return response()->json([
            'status'        => 'success',
            'message'       => 'Pengajuan berhasil disetujui oleh Kepala Dusun dan diteruskan ke Admin.',
            'id_pengajuan'  => $pengajuan->id_pengajuan,
            'no_registrasi' => $pengajuan->no_registrasi,
        ]);
    }

    /**
     * Kadus Setujui beberapa surat sekaligus dari Mobile (all-or-nothing).
     */
    public function bulkSetuju(Request $request)
    {
        $ids = $request->input('ids', []);
        if (is_string($ids)) {
            $ids = array_map('trim', explode(',', $ids));
        }
        if (!is_array($ids)) {
            $ids = [$ids];
        }

        try {
            $result = SuratApprovalService::withDuplicateRetry(
                fn () => SuratApprovalService::kadusBulkSetuju($ids, $request->user()->nik ?? null)
            );
        } catch (SuratApprovalException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
                'failed'  => $e->failures,
            ], 422);
        } catch (\Throwable $e) {
            Log::error('KadusControllerMobile::bulkSetuju error', ['error' => $e->getMessage()]);
            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan sistem saat approval massal.',
            ], 500);
        }

        return response()->json([
            'status'   => 'success',
            'message'  => count($result['approved']) . ' pengajuan berhasil disetujui.',
            'approved' => collect($result['approved'])->map(fn ($a) => [
                'id_pengajuan'  => $a['id_pengajuan'],
                'no_registrasi' => $a['no_registrasi'],
            ])->values(),
        ]);
    }

    /**
     * Kadus Tolak Surat dari Mobile -> ubah status ke 'Ditolak'.
     */
    public function tolak(Request $request, $id)
    {
        $request->validate([
            'keterangan_ditolak' => 'required|string|max:255',
        ], [
            'keterangan_ditolak.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $pengajuan = master_pengajuan::find($id);

        if (!$pengajuan) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pengajuan tidak ditemukan.',
            ], 404);
        }

        $pengajuan->status = 'Ditolak';
        $pengajuan->keterangan_ditolak = $request->keterangan_ditolak;
        $pengajuan->save();

        FcmService::sendToNik(
            $pengajuan->nik,
            'Pengajuan Surat Ditolak',
            "Pengajuan surat Anda tidak dapat diproses: {$request->keterangan_ditolak}",
            ['screen' => 'status_ditolak', 'id_pengajuan' => (string)($pengajuan->id_pengajuan ?? $pengajuan->id)]
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengajuan telah ditolak.',
        ]);
    }
}
