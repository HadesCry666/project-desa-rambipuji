<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\View_data_pengajuan;
use App\Models\master_pengajuan;
use App\Models\master_dusun;
use App\Models\master_surat;
use App\Services\FcmService;
use Illuminate\Http\Request;

class SuratMasukController extends Controller
{
    /**
     * Tampilkan surat masuk untuk Admin.
     * Status yang ditampilkan: 'Disetujui Kepala Dusun'.
     */
    public function index(Request $request)
    {
        $jumlahbaris = 10;
        $katakunci = $request->katakunci;

        $query = View_data_pengajuan::with(['akun', 'surat'])->where('status', 'Disetujui Kepala Dusun');

        // Filter kata kunci (NIK, Nama Pemohon, Nama Surat)
        if (strlen($katakunci)) {
            $query->where(function ($q) use ($katakunci) {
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

        $datapengajuan = $query->orderBy('id_pengajuan', 'desc')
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

        return view('admin.pengajuan_surat.suratmasuk', compact('datapengajuan', 'listDusun', 'listSurat'));
    }

    /**
     * Admin Menyetujui Surat.
     * WAJIB mengisi keterangan_admin terlebih dahulu!
     * Status berubah menjadi 'Disetujui Admin'.
     */
    public function setuju(Request $request, $id_pengajuan)
    {
        $request->validate([
            'keterangan_admin' => 'required|string|max:65000',
        ], [
            'keterangan_admin.required' => 'Keterangan hasil verifikasi admin wajib diisi.',
            'keterangan_admin.max'      => 'Keterangan admin terlalu panjang (maksimal 65.000 karakter).',
        ]);

        $pengajuan = master_pengajuan::findOrFail($id_pengajuan);
        $pengajuan->status = 'Disetujui Admin';
        $pengajuan->keterangan_admin = $request->keterangan_admin;
        $pengajuan->save();

        // 1. Notifikasi ke Warga
        FcmService::sendToNik(
            $pengajuan->nik,
            'Status Surat Diperbarui',
            'Surat Anda telah diverifikasi oleh Admin Desa dan diteruskan ke Sekretaris Desa.',
            ['screen' => 'status_detail', 'id_pengajuan' => (string)$id_pengajuan]
        );

        // 2. Notifikasi ke Sekdes (level 3)
        FcmService::sendToRole(
            3,
            'Surat Masuk untuk Sekdes 📩',
            "Surat warga (NIK: {$pengajuan->nik}) telah disetujui Admin dan siap divalidasi.",
            ['screen' => 'sekdes_surat_masuk', 'id_pengajuan' => (string)$id_pengajuan]
        );

        return redirect()->back()->with('success', 'Pengajuan berhasil disetujui oleh Admin dan diteruskan ke Sekretaris Desa.');
    }

    /**
     * Admin Menolak Surat.
     * Status berubah menjadi 'Ditolak'.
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

        // Notifikasi ke Warga
        FcmService::sendToNik(
            $pengajuan->nik,
            'Pengajuan Surat Ditolak',
            "Pengajuan surat Anda tidak dapat diproses oleh Admin Desa: {$request->keterangan_ditolak}",
            ['screen' => 'status_ditolak', 'id_pengajuan' => (string)$id_pengajuan]
        );

        return redirect()->back()->with('success', 'Status pengajuan berhasil diperbarui menjadi Ditolak.');
    }

    /**
     * Hapus pengajuan.
     */
    public function destroy($id_pengajuan)
    {
        $pengajuan = master_pengajuan::findOrFail($id_pengajuan);
        $pengajuan->delete();

        return redirect()->back()->with('success', 'Pengajuan berhasil dihapus.');
    }
}
