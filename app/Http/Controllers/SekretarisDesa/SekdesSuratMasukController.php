<?php

namespace App\Http\Controllers\SekretarisDesa;

use App\Http\Controllers\Controller;
use App\Models\View_data_pengajuan;
use App\Models\master_pengajuan;
use App\Services\SuratApprovalService;
use App\Services\SuratApprovalException;
use Illuminate\Http\Request;

class SekdesSuratMasukController extends Controller
{
    /**
     * Tampilkan surat masuk berstatus 'Disetujui Admin' untuk Sekretaris Desa.
     */
    public function index(Request $request)
    {
        $katakunci = $request->katakunci;

        $query = View_data_pengajuan::where('status', 'Disetujui Admin');

        if (!empty($katakunci)) {
            $query->where(function ($q) use ($katakunci) {
                $q->where('nik', 'like', "%$katakunci%")
                  ->orWhere('nama_lengkap', 'like', "%$katakunci%")
                  ->orWhere('nama_surat', 'like', "%$katakunci%")
                  ->orWhere('no_registrasi', 'like', "%$katakunci%");
            });
        }

        $datapengajuan = $query->orderBy('id_pengajuan', 'desc')->paginate(10)->appends($request->query());

        return view('sekretarisdesa.suratmasuk.index', compact('datapengajuan'));
    }

    /**
     * Sekdes Menyetujui Surat -> ubah status menjadi 'Disetujui Sekretaris Desa'.
     */
    public function setuju($id_pengajuan)
    {
        try {
            SuratApprovalService::withDuplicateRetry(
                fn () => SuratApprovalService::sekdesSetuju((int) $id_pengajuan)
            );
        } catch (SuratApprovalException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Pengajuan berhasil disetujui oleh Sekretaris Desa dan diteruskan ke Kepala Desa.');
    }

    /**
     * Setujui beberapa surat sekaligus (dari checkbox Select All).
     * Mengikuti business flow existing; all-or-nothing.
     */
    public function bulkSetuju(Request $request)
    {
        $ids = $request->input('ids', []);
        if (!is_array($ids)) {
            $ids = [$ids];
        }

        try {
            $result = SuratApprovalService::withDuplicateRetry(
                fn () => SuratApprovalService::sekdesBulkSetuju($ids)
            );
        } catch (SuratApprovalException $e) {
            $detail = collect($e->failures)->map(fn ($f) => "#{$f['id_pengajuan']}: {$f['message']}")->implode('; ');
            $message = 'Approval massal dibatalkan. ' . ($detail ?: $e->getMessage());
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $message, 'failed' => $e->failures], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        $message = count($result['approved']) . ' pengajuan berhasil disetujui oleh Sekretaris Desa dan diteruskan ke Kepala Desa.';
        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'approved' => collect($result['approved'])->map(fn ($a) => [
                    'id_pengajuan' => $a['id_pengajuan'],
                ])->values(),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Sekdes Menolak Surat -> ubah status menjadi 'Ditolak'.
     */
    public function tolak(Request $request, $id_pengajuan)
    {
        $request->validate([
            'keterangan_ditolak' => 'required|string|max:255',
        ], [
            'keterangan_ditolak.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $pengajuan = master_pengajuan::findOrFail($id_pengajuan);
        $pengajuan->status = 'Ditolak';
        $pengajuan->keterangan_ditolak = $request->keterangan_ditolak;
        $pengajuan->save();

        return redirect()->back()->with('success', 'Pengajuan telah ditolak.');
    }
}
