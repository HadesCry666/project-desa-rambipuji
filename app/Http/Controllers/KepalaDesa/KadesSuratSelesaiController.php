<?php

namespace App\Http\Controllers\KepalaDesa;

use App\Http\Controllers\Controller;
use App\Models\View_data_pengajuan;
use App\Models\master_pengajuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Admin\GeneratePDFController;
use App\Services\SuratNumberService;

class KadesSuratSelesaiController extends Controller
{
    public function index(Request $request)
    {
        $katakunci = $request->katakunci;

        $query = View_data_pengajuan::where('status', 'Selesai');

        if (!empty($katakunci)) {
            $query->where(function ($q) use ($katakunci) {
                $q->where('nik', 'like', "%$katakunci%")
                  ->orWhere('nama_lengkap', 'like', "%$katakunci%")
                  ->orWhere('nama_surat', 'like', "%$katakunci%");
            });
        }

        $datapengajuan = $query->orderBy('id_pengajuan', 'desc')->paginate(10)->appends($request->query());

        return view('kepaladesa.suratselesai.index', compact('datapengajuan'));
    }

    public function cetakPdf($id_pengajuan)
    {
        $pengajuan = master_pengajuan::findOrFail($id_pengajuan);

        // Pastikan nomor_surat_keluar terisi jika belum ada (alokasi atomic).
        if (empty($pengajuan->nomor_surat_keluar)) {
            $pengajuan->nomor_surat_keluar = SuratNumberService::allocateNomorSuratKeluar();
            $pengajuan->save();
        }

        // Selalu re-generate PDF agar perubahan template dan nomor surat terbaru langsung tercermin
        $generateController = new GeneratePDFController();
        $generateController->generateAndStorePdf($id_pengajuan);
        $pengajuan->refresh();

        $filename = basename($pengajuan->file_pdf);
        $filePath = storage_path('app/public/generatesurat/' . $filename);

        if (Storage::disk('public')->exists('generatesurat/' . $filename)) {
            return response()->file($filePath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);
        }

        return redirect()->back()->with('error', 'File PDF tidak ditemukan atau gagal dibuat.');
    }
}
