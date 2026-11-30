<?php

namespace App\Http\Controllers\KepalaDesa;

use App\Http\Controllers\Controller;
use App\Models\View_data_pengajuan;
use App\Models\master_pengajuan;
use App\Services\SuratApprovalService;
use App\Services\SuratApprovalException;
use App\Services\SuratNumberService;
use Illuminate\Http\Request;

class KadesSuratMasukController extends Controller
{
    /**
     * Tampilkan surat masuk berstatus 'Disetujui Sekretaris Desa' untuk Kepala Desa.
     * Surat berstatus 'Selesai' otomatis TIDAK akan tampil di halaman ini.
     */
    public function index(Request $request)
{
    $katakunci = $request->katakunci;

    $query = View_data_pengajuan::where(
        'status',
        'Disetujui Sekretaris Desa'
    );

    if (!empty($katakunci)) {
        $query->where(function ($q) use ($katakunci) {
            $q->where('nik', 'like', "%{$katakunci}%")
              ->orWhere('nama_lengkap', 'like', "%{$katakunci}%")
              ->orWhere('nama_surat', 'like', "%{$katakunci}%")
              ->orWhere('no_registrasi', 'like', "%{$katakunci}%");
        });
    }

    $datapengajuan = $query
        ->orderBy('id_pengajuan', 'desc')
        ->paginate(10)
        ->appends($request->query());


    // ==========================================
    // PREVIEW Nomor Final Surat (tampilan saja).
    //
    // Catatan penting: peekNomorSuratKeluar() TIDAK menulis ke database
    // dan TIDAK memakai nomor final milik pengajuan lain. Ia hanya
    // menghitung "nomor berikutnya" dari counter/MAX, sehingga aman
    // dipanggil saat membuka halaman maupun saat refresh.
    //
    // Nomor final RESMI baru dibuat oleh allocateNomorSuratKeluar()
    // di dalam transaksi persetujuan (SuratApprovalService::kadesSetuju).
    // ==========================================

    $previewNomorFinal = SuratNumberService::peekNomorSuratKeluar();
    $noRegistrasi = $previewNomorFinal;

    return view(
        'kepaladesa.suratmasuk.index',
        compact(
            'datapengajuan',
            'previewNomorFinal',
            'noRegistrasi'
        )
    );
}

    /**
     * Generate Nomor Surat Keluar Resmi.
     * Format: 511/{nomor_urut}/35.09.13.2006/{tahun}
     * Contoh: 511/135/35.09.13.2006/2026
     * - 511          : kode tetap
     * - nomor_urut   : auto-increment per tahun (reset setiap tahun baru)
     * - 35.09.13.2006: kode desa tetap
     * - tahun        : tahun saat ini
     *
     * Dipakai Web & Mobile melalui satu service yang sama. Method ini
     * hanya untuk preview/tampilan; alokasi resmi yang concurrency-safe
     * dilakukan di dalam transaksi approval.
     */
    public static function generateNomorSuratKeluar(): string
{
    return SuratNumberService::peekNomorSuratKeluar();
}

/**
 * Alokasi nomor final yang atomic (dipakai di dalam transaksi approval).
 */
public static function allocateNomorSuratKeluar(): string
{
    return SuratNumberService::allocateNomorSuratKeluar();
}

   public function setuju($id_pengajuan)
{
    try {
        $pengajuan = SuratApprovalService::withDuplicateRetry(
            fn () => SuratApprovalService::kadesSetuju((int) $id_pengajuan, true)
        );
    } catch (SuratApprovalException $e) {
        return redirect()
            ->back()
            ->with('error', $e->getMessage());
    }

    return redirect()
        ->back()
        ->with(
            'success',
            'Surat berhasil disahkan dengan Tanda Tangan Digital Kepala Desa. Nomor surat: ' . $pengajuan->nomor_surat_keluar
        );
}

/**
 * Sahkan beberapa surat sekaligus (dari checkbox Select All).
 * Setiap surat mendapat nomor final unik; all-or-nothing.
 */
public function bulkSetuju(Request $request)
{
    $ids = $request->input('ids', []);
    if (!is_array($ids)) {
        $ids = [$ids];
    }

    try {
        $result = SuratApprovalService::withDuplicateRetry(
            fn () => SuratApprovalService::kadesBulkSetuju($ids, true)
        );
    } catch (SuratApprovalException $e) {
        $detail = collect($e->failures)->map(fn ($f) => "#{$f['id_pengajuan']}: {$f['message']}")->implode('; ');
        $message = 'Pengesahan massal dibatalkan. ' . ($detail ?: $e->getMessage());
        if ($request->wantsJson()) {
            return response()->json(['status' => 'error', 'message' => $message, 'failed' => $e->failures], 422);
        }

        return redirect()->back()->with('error', $message);
    }

    $message = count($result['approved']) . ' surat berhasil disahkan dengan Tanda Tangan Digital Kepala Desa.';
    if ($request->wantsJson()) {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'approved' => collect($result['approved'])->map(fn ($a) => [
                'id_pengajuan' => $a['id_pengajuan'],
                'nomor_surat_keluar' => $a['nomor_surat_keluar'],
            ])->values(),
        ]);
    }

    return redirect()
        ->back()
        ->with('success', $message);
}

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

        return redirect()->back()->with('success', 'Pengajuan surat ditolak oleh Kepala Desa.');
    }
}
