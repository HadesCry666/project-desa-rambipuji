<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\master_pengajuan;
use App\Models\master_pengaduan;
use App\Models\View_data_pengajuan;
use App\Http\Controllers\Admin\GeneratePDFController;
use App\Services\SuratApprovalService;
use App\Services\SuratApprovalException;
use App\Services\FcmService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class KadesControllerMobile extends Controller
{
    /**
     * Dashboard Statistics untuk Kepala Desa di Mobile.
     */
    public function dashboard(Request $request)
    {
        $menungguCount  = master_pengajuan::where('status', 'Disetujui Sekretaris Desa')->count();
        $selesaiCount   = master_pengajuan::where('status', 'Selesai')->count();
        $ditolakCount   = master_pengajuan::where('status', 'Ditolak')->count();
        $pengaduanCount = master_pengaduan::count();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'menunggu_persetujuan' => $menungguCount,
                'selesai'              => $selesaiCount,
                'ditolak'              => $ditolakCount,
                'total_pengaduan'      => $pengaduanCount,
            ],
        ]);
    }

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
     * Tampilkan daftar Surat Masuk untuk Kades di Mobile.
     * Mengembalikan status 'Disetujui Sekretaris Desa' dan 'Selesai'.
     */
    public function suratmasuk(Request $request)
    {
        $query = View_data_pengajuan::query();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->whereIn('status', ['Disetujui Sekretaris Desa', 'Selesai']);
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
     * Kades Setujui Surat dari Mobile:
     * 1. Nomor final digenerate backend (atomic, satu service dengan Web) —
     *    nilai dari Flutter TIDAK dipercaya.
     * 2. Ubah status menjadi 'Selesai'
     * 3. Panggil GeneratePDFController untuk buat PDF resmi + TTD Digital Kades
     * 4. Simpan file PDF & kembalikan URL file PDF
     */
    public function setuju(Request $request, $id)
    {
        try {
            $pengajuan = SuratApprovalService::withDuplicateRetry(
                fn() => SuratApprovalService::kadesSetuju((int) $id, true)
            );
        } catch (SuratApprovalException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('KadesControllerMobile::setuju error', ['error' => $e->getMessage()]);
            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan sistem saat mengesahkan surat: ' . $e->getMessage(),
            ], 500);
        }

        // Ambil data terbaru untuk mengembalikan file_pdf_url
        $updated = master_pengajuan::find($id);
        $pdfUrl = null;
        if ($updated && $updated->file_pdf && $updated->file_pdf !== '-') {
            $pdfUrl = asset('storage/generatesurat/' . basename($updated->file_pdf));
        }

        return response()->json([
            'status'             => 'success',
            'message'            => 'Surat berhasil disahkan dengan Tanda Tangan Digital Kepala Desa. Nomor surat: ' . $pengajuan->nomor_surat_keluar,
            'id_pengajuan'       => (int) $id,
            'nomor_surat_keluar' => $pengajuan->nomor_surat_keluar,
            'file_pdf_url'       => $pdfUrl,
        ]);
    }

    /**
     * Kades Sahkan beberapa surat sekaligus dari Mobile (all-or-nothing,
     * tiap surat mendapat nomor final unik).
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
                fn() => SuratApprovalService::kadesBulkSetuju($ids, true)
            );
        } catch (SuratApprovalException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
                'failed'  => $e->failures,
            ], 422);
        } catch (\Throwable $e) {
            Log::error('KadesControllerMobile::bulkSetuju error', ['error' => $e->getMessage()]);
            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan sistem saat pengesahan massal: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'status'   => 'success',
            'message'  => count($result['approved']) . ' surat berhasil disahkan dengan Tanda Tangan Digital Kepala Desa.',
            'approved' => collect($result['approved'])->map(function ($a) {
                $pdfUrl = null;
                if (!empty($a['pengajuan']->file_pdf) && $a['pengajuan']->file_pdf !== '-') {
                    $pdfUrl = asset('storage/generatesurat/' . basename($a['pengajuan']->file_pdf));
                }

                return [
                    'id_pengajuan'       => $a['id_pengajuan'],
                    'nomor_surat_keluar' => $a['nomor_surat_keluar'],
                    'file_pdf_url'       => $pdfUrl,
                ];
            })->values(),
        ]);
    }

    /**
     * Kades Tolak Surat dari Mobile -> ubah status ke 'Ditolak'.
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
            "Pengajuan surat Anda tidak dapat diproses oleh Kepala Desa: {$request->keterangan_ditolak}",
            ['screen' => 'status_ditolak', 'id_pengajuan' => (string)($pengajuan->id_pengajuan ?? $pengajuan->id)]
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengajuan surat ditolak oleh Kepala Desa.',
        ]);
    }

    /**
     * Monitoring Pengaduan Masyarakat (Read-Only) untuk Kades.
     */
    public function pengaduan(Request $request)
    {
        $pengaduan = DB::table('master_pengaduan')
            ->join('master_penduduks', 'master_pengaduan.nik', '=', 'master_penduduks.nik')
            ->select(
                'master_pengaduan.id',
                'master_pengaduan.nik',
                'master_penduduks.nama_lengkap AS nama_pemohon',
                'master_pengaduan.kategori',
                'master_pengaduan.ulasan',
                'master_pengaduan.foto1',
                'master_pengaduan.feedback AS feedback_admin',
                'master_pengaduan.created_at',
                'master_pengaduan.updated_at'
            )
            ->orderBy('master_pengaduan.created_at', 'desc')
            ->get();

        $pengaduan->transform(function ($item) {
            $item->foto1_url = $item->foto1 ? asset('storage/' . $item->foto1) : null;
            $item->is_responded = !empty($item->feedback_admin);
            return $item;
        });

        return response()->json([
            'status' => 'success',
            'total'  => $pengaduan->count(),
            'data'   => $pengaduan,
        ]);
    }
}
