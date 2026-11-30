<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\master_pengajuan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StatusDiajukanControllerMobile extends Controller
{
    /**
     * Tampilkan daftar pengajuan yang sedang diproses milik user yang sedang login.
     * Status: Diajukan, Disetujui Kepala Dusun, Disetujui Admin, Disetujui Sekretaris Desa.
     * NIK diambil dari token Sanctum — tidak bisa di-spoof.
     *
     * Perbaikan: NIK di-trim dan query menggunakan TRIM() di SQL untuk menghindari
     * mismatch akibat spasi tersembunyi. Juga ada fallback lookup NIK yang valid
     * dari master_penduduks agar pengajuan yang dibuat Kadus atas nama warga tetap muncul.
     */
    public function index(Request $request)
    {
        // Trim NIK untuk mencegah mismatch akibat spasi tersembunyi
        $nik = trim((string) $request->user()->nik);

        // Fallback: pastikan NIK benar-benar ada di master_penduduks
        // Ini menangani kasus di mana NIK di master_akun punya format berbeda
        $nikFromPenduduk = DB::table('master_penduduks')
            ->whereRaw('TRIM(nik) = ?', [$nik])
            ->value('nik');

        // Gunakan NIK dari master_penduduks jika ditemukan (format persis seperti di DB)
        // sehingga pengajuan yang dibuat Kadus atas nama warga bisa cocok
        $nikQuery = $nikFromPenduduk ?? $nik;

        $data = DB::table('master_pengajuan')
            ->join('master_surat', 'master_pengajuan.id_surat', '=', 'master_surat.id_surat')
            ->select(
                'master_pengajuan.id_pengajuan',
                'master_surat.nama_surat',
                'master_pengajuan.keperluan',
                'master_pengajuan.tanggal_diajukan',
                'master_pengajuan.status',
                'master_pengajuan.no_registrasi',
                'master_pengajuan.keterangan_admin',
                'master_pengajuan.created_at',
            )
            ->whereRaw('TRIM(master_pengajuan.nik) = ?', [$nikQuery])
            ->whereIn('master_pengajuan.status', [
                'Diajukan',
                'Disetujui Kepala Dusun',
                'Disetujui Admin',
                'Disetujui Sekretaris Desa',
                'Disetujui RW',
                'Disetujui Sekdes',
            ])
            ->orderBy('master_pengajuan.created_at', 'desc')
            ->get();

        return response()->json([
            'status'   => 'success',
            'total'    => $data->count(),
            'data'     => $data,
            // Field debug NIK dihapus di production — hanya untuk verifikasi sementara
            // 'debug_nik' => $nikQuery,
        ]);
    }

    /**
     * Hapus pengajuan milik user yang sedang login.
     * Hanya boleh hapus pengajuan milik sendiri yang masih berstatus 'Diajukan'.
     */
    public function destroy(Request $request, $id)
    {
        $nik = trim((string) $request->user()->nik);

        $pengajuan = master_pengajuan::find($id);

        if (!$pengajuan) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pengajuan tidak ditemukan.',
            ], 404);
        }

        // Pastikan pengajuan milik user yang login (trim keduanya untuk toleransi spasi)
        if (trim((string) $pengajuan->nik) !== $nik) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak. Pengajuan bukan milik Anda.',
            ], 403);
        }

        // Hanya boleh hapus jika masih berstatus 'Diajukan' atau 'Ditolak'
        if (!in_array($pengajuan->status, ['Diajukan', 'Ditolak'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pengajuan tidak dapat dihapus karena sedang dalam proses verifikasi berjenjang.',
            ], 422);
        }

        // Hapus file-file foto lampiran di storage jika ada
        for ($i = 1; $i <= 8; $i++) {
            $fotoKey = 'foto' . $i;
            if (!empty($pengajuan->$fotoKey)) {
                $cleanPath = str_replace('storage/', '', $pengajuan->$fotoKey);
                if (Storage::disk('public')->exists($cleanPath)) {
                    Storage::disk('public')->delete($cleanPath);
                }
            }
        }

        $pengajuan->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengajuan berhasil dihapus.',
        ]);
    }
}
