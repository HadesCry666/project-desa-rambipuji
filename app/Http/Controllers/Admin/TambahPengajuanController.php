<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\master_penduduk;
use App\Models\master_surat;
use App\Models\master_kartukeluarga;
use App\Models\master_dusun;
use App\Models\master_pengajuan;
use App\Services\SuratNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TambahPengajuanController extends Controller
{
    public function index()
{
    $datapenduduk = master_penduduk::orderBy('nama_lengkap')->get();
    $datasurat = master_surat::orderBy('nama_surat')->get();

    /*
    |--------------------------------------------------------------------------
    | Preview nomor registrasi (tampilan saja; nomor resmi dialokasikan
    | backend secara atomic saat penyimpanan)
    |--------------------------------------------------------------------------
    */

    $noRegistrasi = SuratNumberService::peekNoRegistrasi('--');

    return view(
        'admin.pengajuan_surat.tambah_pengajuan',
        compact(
            'datapenduduk',
            'datasurat',
            'noRegistrasi'
        )
    );
}

    public function store(Request $request)
    {
        $request->validate([
            'no_registrasi'    => 'nullable|string|max:100',
            'nik'              => 'required|string|exists:master_penduduks,nik',
            'id_surat'         => 'required|string|exists:master_surat,id_surat',
            'keterangan_admin' => 'required|string|max:65000',
            'keperluan'        => 'nullable|string|max:65000',
            'foto'             => 'nullable|array|max:8',
            'foto.*'           => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ], [
            'nik.required'              => 'NIK / Nama Penduduk wajib dipilih.',
            'id_surat.required'         => 'Jenis Surat wajib dipilih.',
            'keterangan_admin.required' => 'Keterangan / keperluan surat wajib diisi.',
            'keterangan_admin.max'      => 'Keterangan surat terlalu panjang (maksimal 65.000 karakter).',
        ]);

        // Nomor registrasi dialokasikan backend (atomic); nilai dari form
        // hanya preview dan tidak dipercaya untuk menghindari duplikat.
        $kodeDusun = SuratNumberService::dusunCodeForWargaNik($request->nik) ?? '--';
        try {
            $noRegistrasi = SuratNumberService::allocateNoRegistrasi($kodeDusun);
        } catch (\Throwable $e) {
            report($e);
            $maxNum = SuratNumberService::maxRegistrasi((int) date('Y'), (int) date('n'));
            $noRegistrasi = SuratNumberService::formatRegistrasi($maxNum + 1, $kodeDusun);
        }

        $keteranganFinal = $request->filled('keterangan_admin')
            ? $request->keterangan_admin
            : $request->keperluan;

        $data = [
            'no_registrasi'    => $noRegistrasi,
            'nik'              => $request->nik,
            'id_surat'         => $request->id_surat,
            'keterangan_admin' => $keteranganFinal,
            'keperluan'        => $keteranganFinal,
            'status'           => 'Disetujui Admin',
            'tanggal_diajukan' => Carbon::now()->toDateString(),
        ];

        // Upload foto jika ada (maks 8)
        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $index => $file) {
                if ($index >= 8) break;
                $fotoKey        = 'foto' . ($index + 1);
                $path           = $file->store('pengajuan', 'public');
                $data[$fotoKey] = 'storage/' . $path;
            }
        }

        master_pengajuan::create($data);

        return redirect()->route('pengajuan.tambah.index')
            ->with('success', 'Pengajuan surat berhasil ditambahkan dengan Nomor Registrasi Kepala Dusun.');
    }

    public function getFormKeterangan(Request $request)
    {
        $request->validate([
            'id_surat' => 'required|string|exists:master_surat,id_surat',
            'nik'      => 'nullable|string',
        ]);

        $surat = master_surat::where('id_surat', $request->id_surat)->firstOrFail();
        $penduduk = $request->filled('nik')
            ? master_penduduk::where('nik', $request->nik)->first()
            : null;
        $kk = ($penduduk && !empty($penduduk->no_kk))
            ? master_kartukeluarga::where('no_kk', $penduduk->no_kk)->first()
            : null;

        $r = (object) [
            'id_pengajuan' => 'tambah',
            'nama_surat'   => $surat->nama_surat,
            'nama_lengkap' => $penduduk->nama_lengkap ?? '',
            'nik'          => $penduduk->nik ?? '',
            'alamat'       => $kk->alamat ?? '',
            'rt'           => $kk->rt ?? '',
            'rw'           => $kk->rw ?? '',
            'dusun'        => $kk->dusun ?? '',
            'keperluan'    => '',
        ];

        return view('admin.pengajuan_surat.partials.form_keterangan_modal', compact('r'));
    }

    public function getDusunByNik($nik)
{
    $penduduk = master_penduduk::where('nik', $nik)->first();

    if (!$penduduk) {
        return response()->json([
            'success' => false,
            'message' => 'Data penduduk tidak ditemukan.'
        ], 404);
    }

    $kk = master_kartukeluarga::where(
        'no_kk',
        $penduduk->no_kk
    )->first();

    if (!$kk) {
        return response()->json([
            'success' => false,
            'message' => 'Data KK tidak ditemukan.'
        ], 404);
    }

    $dusun = master_dusun::where(
        'nama_dusun',
        trim($kk->dusun)
    )->first();

    if (!$dusun) {
        return response()->json([
            'success' => false,
            'message' => 'Dusun "' . $kk->dusun . '" tidak ditemukan di master dusun.'
        ], 404);
    }

    $nomorDusun = str_pad(
        $dusun->id_dusun,
        2,
        '0',
        STR_PAD_LEFT
    );

    return response()->json([
        'success' => true,
        'nik' => $penduduk->nik,
        'no_kk' => $penduduk->no_kk,
        'nama_dusun' => $dusun->nama_dusun,
        'id_dusun' => $dusun->id_dusun,
        'nomor_dusun' => $nomorDusun,
    ]);
}
}
