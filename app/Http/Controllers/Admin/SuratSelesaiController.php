<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\View_data_pengajuan;
use App\Models\master_pengajuan;
use App\Models\master_dusun;
use App\Models\master_surat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Admin\GeneratePDFController;

class SuratSelesaiController extends Controller
{
    public function index(Request $request)
    {
        $jumlahbaris = 10;
        $katakunci = $request->katakunci;
    
        // Tampilkan surat berstatus 'Disetujui Admin', 'Disetujui Sekretaris Desa', dan 'Selesai'
        $query = View_data_pengajuan::with(['akun', 'surat'])->whereIn('status', ['Disetujui Admin', 'Disetujui Sekretaris Desa', 'Selesai']);

        if (strlen($katakunci)) {
            $query->where(function($q) use ($katakunci) {
                $q->where('nik', 'like', "%$katakunci%")
                    ->orWhere('nama_lengkap', 'like', "%$katakunci%")
                    ->orWhere('nama_surat', 'like', "%$katakunci%");
            });
        }

        // Filter Rentang Tanggal Pengajuan
        if ($request->filled('tanggal_awal') && $request->filled('tanggal_akhir')) {
            $query->whereRaw("COALESCE(STR_TO_DATE(tanggal_diajukan, '%d/%m/%Y'), created_at) BETWEEN ? AND ?", [
                $request->tanggal_awal,
                $request->tanggal_akhir
            ]);
        } elseif ($request->filled('tanggal_awal')) {
            $query->whereRaw("COALESCE(STR_TO_DATE(tanggal_diajukan, '%d/%m/%Y'), created_at) >= ?", [
                $request->tanggal_awal
            ]);
        } elseif ($request->filled('tanggal_akhir')) {
            $query->whereRaw("COALESCE(STR_TO_DATE(tanggal_diajukan, '%d/%m/%Y'), created_at) <= ?", [
                $request->tanggal_akhir
            ]);
        }

        // Filter Dusun
        if ($request->filled('dusun')) {
            $query->where(function ($q) use ($request) {
                $q->where('dusun', $request->dusun)
                  ->orWhere('nama_dusun', $request->dusun)
                  ->orWhere('dusun', 'like', '%' . $request->dusun . '%')
                  ->orWhere('nama_dusun', 'like', '%' . $request->dusun . '%');
            });
        }

        // Filter Jenis Surat
        if ($request->filled('id_surat')) {
            $query->where('id_surat', $request->id_surat);
        }

        // Prioritaskan surat yang berstatus Selesai di paling atas, lalu ID pengajuan terbaru
        $datapengajuan = $query
            ->orderByRaw("CASE WHEN status = 'Selesai' THEN 0 WHEN status = 'Disetujui Sekretaris Desa' THEN 1 ELSE 2 END")
            ->orderBy('id_pengajuan', 'desc')
            ->paginate($jumlahbaris)
            ->appends($request->query());

        // List untuk dropdown filter (menampilkan seluruh 6 dusun resmi Desa Rambipuji)
        $daftarDusunTetap = collect([
            'Curah Ancar',
            'Gudang Karang',
            'Gudang Rejo',
            'Kaliputih',
            'Kidul Pasar',
            'Krajan',
        ]);

        $listDusun = $daftarDusunTetap
            ->merge(master_dusun::pluck('nama_dusun'))
            ->merge(View_data_pengajuan::whereNotNull('dusun')->distinct()->pluck('dusun'))
            ->merge(View_data_pengajuan::whereNotNull('nama_dusun')->distinct()->pluck('nama_dusun'))
            ->filter()
            ->map(function ($d) {
                return trim(preg_replace('/^dusun\s+/i', '', (string)$d));
            })
            ->unique()
            ->sort()
            ->values();

        $listSurat = master_surat::orderBy('nama_surat')->get(['id_surat', 'nama_surat']);

        return view('admin.pengajuan_surat.suratselesai', compact('datapengajuan', 'listDusun', 'listSurat'));
    }
    
    public function cetakPdf($id_pengajuan)
    {
        $pengajuan = master_pengajuan::findOrFail($id_pengajuan);

        // Pastikan nomor_surat_keluar terisi jika belum ada (alokasi atomic).
        if (empty($pengajuan->nomor_surat_keluar)) {
            $pengajuan->nomor_surat_keluar = \App\Services\SuratNumberService::allocateNomorSuratKeluar();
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

    public function destroy($id_pengajuan)
    {
        // Cari ke model asli
        $pengajuan = master_pengajuan::findOrFail($id_pengajuan);
    
        $pengajuan->delete();
    
        return redirect()->back()->with('success', 'Pengajuan berhasil dihapus.');
    }
}
