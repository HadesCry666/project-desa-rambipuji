<?php

namespace App\Http\Controllers\KepalaDusun;

use App\Http\Controllers\Controller;
use App\Models\master_dusun;
use App\Models\View_data_pengajuan;
use App\Models\master_pengajuan;
use App\Services\SuratApprovalService;
use App\Services\SuratApprovalException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KadusSuratMasukController extends Controller
{
    /**
     * Tampilkan surat masuk berstatus 'Diajukan' untuk Kepala Dusun.
     */
    public function index(Request $request)
    {
        $katakunci = $request->katakunci;

        $namaDusun = $this->getNamaDusunKadus();

        $query = View_data_pengajuan::where('status', 'Diajukan');
        if (!empty($namaDusun)) {
            $cleanDusun = strtolower(trim($namaDusun));
            $query->where(function ($q) use ($cleanDusun, $namaDusun) {
                $q->whereRaw('LOWER(TRIM(dusun)) = ?', [$cleanDusun])
                  ->orWhere('dusun', 'LIKE', '%' . $namaDusun . '%');
            });
        }

        if (!empty($katakunci)) {
            $query->where(function ($q) use ($katakunci) {
                $q->where('nik', 'like', "%$katakunci%")
                  ->orWhere('nama_lengkap', 'like', "%$katakunci%")
                  ->orWhere('nama_surat', 'like', "%$katakunci%")
                  ->orWhere('no_registrasi', 'like', "%$katakunci%");
            });
        }

        $datapengajuan = $query->orderBy('id_pengajuan', 'desc')->paginate(10)->appends($request->query());

        return view('kepaladusun.suratmasuk.index', compact('datapengajuan'));
    }

    /**
     * Setujui pengajuan surat (Kadus) -> ubah status menjadi 'Disetujui Kepala Dusun'.
     * Nomor registrasi unik digenerate backend (atomic, concurrency-safe).
     */
    public function setuju($id_pengajuan)
    {
        try {
            $pengajuan = SuratApprovalService::withDuplicateRetry(
                fn () => SuratApprovalService::kadusSetuju((int) $id_pengajuan, $this->getNikKadus())
            );
        } catch (SuratApprovalException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Pengajuan berhasil disetujui oleh Kepala Dusun dan diteruskan ke Admin. Nomor registrasi: ' . $pengajuan->no_registrasi);
    }

    /**
     * Setujui beberapa surat sekaligus (dari checkbox Select All).
     * All-or-nothing: bila satu gagal, seluruh batch dibatalkan.
     */
    public function bulkSetuju(Request $request)
    {
        $ids = $request->input('ids', []);
        if (!is_array($ids)) {
            $ids = [$ids];
        }

        try {
            $result = SuratApprovalService::withDuplicateRetry(
                fn () => SuratApprovalService::kadusBulkSetuju($ids, $this->getNikKadus())
            );
        } catch (SuratApprovalException $e) {
            $detail = collect($e->failures)->map(fn ($f) => "#{$f['id_pengajuan']}: {$f['message']}")->implode('; ');
            $message = 'Approval massal dibatalkan. ' . ($detail ?: $e->getMessage());
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $message, 'failed' => $e->failures], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        $message = count($result['approved']) . ' pengajuan berhasil disetujui oleh Kepala Dusun dan diteruskan ke Admin.';
        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'approved' => collect($result['approved'])->map(fn ($a) => [
                    'id_pengajuan' => $a['id_pengajuan'],
                    'no_registrasi' => $a['no_registrasi'],
                ])->values(),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Tolak pengajuan surat (Kadus) -> ubah status menjadi 'Ditolak'.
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

    /**
     * Tampilkan surat selesai untuk Kepala Dusun.
     */
    public function suratselesai(Request $request)
    {
        $katakunci = $request->katakunci;

        $namaDusun = $this->getNamaDusunKadus();

        $query = View_data_pengajuan::whereIn('status', ['Disetujui Kepala Dusun', 'Disetujui Admin', 'Disetujui Sekretaris Desa', 'Selesai']);
        if (!empty($namaDusun)) {
            $cleanDusun = strtolower(trim($namaDusun));
            $query->where(function ($q) use ($cleanDusun, $namaDusun) {
                $q->whereRaw('LOWER(TRIM(dusun)) = ?', [$cleanDusun])
                  ->orWhere('dusun', 'LIKE', '%' . $namaDusun . '%');
            });
        }

        if (!empty($katakunci)) {
            $query->where(function ($q) use ($katakunci) {
                $q->where('nik', 'like', "%$katakunci%")
                  ->orWhere('nama_lengkap', 'like', "%$katakunci%")
                  ->orWhere('nama_surat', 'like', "%$katakunci%");
            });
        }

        $datapengajuan = $query->orderBy('id_pengajuan', 'desc')->paginate(10)->appends($request->query());

        return view('kepaladusun.suratselesai.index', compact('datapengajuan'));
    }

    /**
     * Tampilkan surat ditolak untuk Kepala Dusun.
     */
    public function suratditolak(Request $request)
    {
        $katakunci = $request->katakunci;

        $namaDusun = $this->getNamaDusunKadus();

        $query = View_data_pengajuan::where('status', 'Ditolak');
        if (!empty($namaDusun)) {
            $cleanDusun = strtolower(trim($namaDusun));
            $query->where(function ($q) use ($cleanDusun, $namaDusun) {
                $q->whereRaw('LOWER(TRIM(dusun)) = ?', [$cleanDusun])
                  ->orWhere('dusun', 'LIKE', '%' . $namaDusun . '%');
            });
        }

        if (!empty($katakunci)) {
            $query->where(function ($q) use ($katakunci) {
                $q->where('nik', 'like', "%$katakunci%")
                  ->orWhere('nama_lengkap', 'like', "%$katakunci%")
                  ->orWhere('nama_surat', 'like', "%$katakunci%");
            });
        }

        $datapengajuan = $query->orderBy('id_pengajuan', 'desc')->paginate(10)->appends($request->query());

        return view('kepaladusun.suratditolak.index', compact('datapengajuan'));
    }
    
    private function getNamaDusunKadus()
{
    $nikKadus = $this->getNikKadus();

    $dusun = master_dusun::where('nik', $nikKadus)
        ->first();

    if (!$dusun) {
        abort(403, 'Data Kepala Dusun tidak ditemukan.');
    }

    return $dusun->nama_dusun;
}

    private function getNikKadus(): ?string
    {
        return session('nik') ?? (Auth::user()->nik ?? null);
    }
}
