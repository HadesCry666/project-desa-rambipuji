<?php 
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\master_penduduk;
use App\Models\master_kartukeluarga;

use PDF; 

class GeneratePDFController extends Controller
{

public function generateAndStorePdf($id_pengajuan)
{
    $data = DB::table('view_data_pengajuan')->where('id_pengajuan', $id_pengajuan)->first();
    if (!$data) {
        return response()->json(['success' => false, 'message' => 'Data tidak ditemukan.'], 404);
    }

    // Ambil data langsung dari master_pengajuan untuk memastikan nomor_surat_keluar dan no_registrasi tersedia
    $master = DB::table('master_pengajuan')->where('id_pengajuan', $id_pengajuan)->first();
    if ($master) {
        $data->nomor_surat_keluar = $master->nomor_surat_keluar ?? ($data->nomor_surat_keluar ?? null);
        $data->no_registrasi       = $master->no_registrasi ?? ($data->no_registrasi ?? null);
        $data->status              = $master->status ?? $data->status;
        $data->keterangan_admin    = $master->keterangan_admin ?? ($data->keterangan_admin ?? null);
        $data->keperluan           = $master->keperluan ?? ($data->keperluan ?? null);
    }

    // Tentukan sumber keterangan surat sesuai alur persetujuan:
    // Setelah disetujui admin (termasuk tahap Sekdes, Kades, dan Selesai),
    // WAJIB menggunakan keterangan_admin dari master_pengajuan.
    // Jika keterangan_admin kosong/null, tangani secara aman ('-') tanpa otomatis kembali ke keperluan.
    // Sebelum disetujui admin, pertahankan perilaku lama (keperluan).
    $statusLower = strtolower(trim($data->status ?? ''));
    $approvedStatuses = [
        'disetujui admin',
        'disetujui sekretaris desa',
        'disetujui sekdes',
        'selesai',
    ];
    $isApprovedByAdmin = in_array($statusLower, $approvedStatuses, true)
        || (!empty($data->keterangan_admin) && !in_array($statusLower, ['diajukan', 'disetujui kepala dusun'], true));

    if ($isApprovedByAdmin) {
        $data->keterangan_surat = (!empty($data->keterangan_admin) && trim($data->keterangan_admin) !== '')
            ? trim($data->keterangan_admin)
            : '-';
    } else {
        $data->keterangan_surat = $data->keperluan ?? '';
    }

    $surat = DB::table('master_surat')->where('id_surat', $data->id_surat)->first();
    if (!$surat || !$surat->nama_surat) {
        return response()->json(['success' => false, 'message' => "Data jenis surat tidak ditemukan."], 404);
    }

    // Bangun data dan format teks surat secara dinamis menggunakan TemplateSuratService
    $configSurat = \App\Services\TemplateSuratService::buildSuratData($data, $surat);

    // Gunakan SATU template dinamis utama untuk seluruh jenis surat
    $pdf = PDF::loadView('generate.surat_utama', compact('data', 'configSurat'))->setPaper('A4', 'portrait');

    $fileName = "{$data->id_surat}" . Str::slug($data->nama_lengkap) . "{$data->id_pengajuan}_" . time() . ".pdf";

    if (!Storage::disk('public')->exists('generatesurat')) {
        Storage::disk('public')->makeDirectory('generatesurat');
    }

    Storage::disk('public')->put("generatesurat/{$fileName}", $pdf->output());

    DB::table('master_pengajuan')->where('id_pengajuan', $id_pengajuan)->update([
        'file_pdf' => $fileName,
    ]);

    return response()->json(['success' => true, 'message' => 'PDF berhasil dibuat dan disimpan.']);
}

}