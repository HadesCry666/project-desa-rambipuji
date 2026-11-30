<?php

namespace App\Http\Controllers\KepalaDusun;

use App\Http\Controllers\Controller;
use App\Models\master_penduduk;
use App\Models\master_surat;
use App\Models\master_pengajuan;
use App\Models\master_kartukeluarga;
use App\Models\master_dusun;
use App\Services\SuratApprovalException;
use App\Services\SuratNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class KadusTambahPengajuanController extends Controller
{
    public function index()
{
    $nikKadus = session('nik') ?? Auth::user()->nik;

    $dusun = master_dusun::where('nik', $nikKadus)->first();

    if (!$dusun) {
        return back()->withErrors([
            'no_registrasi' => 'Data dusun Kepala Dusun tidak ditemukan.'
        ]);
    }

    // Penduduk dibatasi sesuai dusun Kasun yang login (filter di query DB).
    $datapenduduk = $this->pendudukQueryForKadus($dusun->nama_dusun)
        ->orderBy('master_penduduks.nama_lengkap')
        ->select('master_penduduks.*')
        ->get();
    $datasurat = master_surat::orderBy('nama_surat')->get();

    // Nomor dusun
    $nomorDusun = str_pad(
        $dusun->id_dusun,
        2,
        '0',
        STR_PAD_LEFT
    );

    // Preview nomor registrasi (tampilan saja; nomor resmi dialokasikan
    // backend secara atomic saat pengajuan disimpan).
    $noRegistrasi = SuratNumberService::peekNoRegistrasi($nomorDusun);

    return view(
        'kepaladusun.tambah_pengajuan.index',
        compact(
            'datapenduduk',
            'datasurat',
            'noRegistrasi'
        )
    );
}
    public function getKKList()
    {
        $namaDusun = $this->getNamaDusunKadusLogin();

        $query = DB::table('master_kartukeluargas')
            ->select('no_kk', 'alamat', 'rt', 'rw', 'dusun')
            ->orderBy('no_kk');

        $this->applyDusunFilter($query, $namaDusun, 'dusun');

        return response()->json(['status' => 'success', 'data' => $query->get()]);
    }

    /**
     * Ambil daftar anggota keluarga berdasarkan No. KK (AJAX).
     * KK di luar dusun Kasun yang login ditolak.
     */
    public function getAnggotaKK($no_kk)
    {
        $namaDusun = $this->getNamaDusunKadusLogin();

        $kk = DB::table('master_kartukeluargas')->where('no_kk', $no_kk)->first();
        if (!$kk) {
            return response()->json(['status' => 'error', 'message' => 'Nomor KK tidak ditemukan.'], 404);
        }
        if (!empty($kk->dusun) && !SuratNumberService::dusunMatch($kk->dusun, $namaDusun)) {
            return response()->json(['status' => 'error', 'message' => 'Data KK bukan dari dusun Anda.'], 403);
        }

        $anggota = DB::table('master_penduduks')
            ->where('no_kk', $no_kk)
            ->select('nik', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'status_keluarga')
            ->get();

        return response()->json(['status' => 'success', 'no_kk' => $no_kk, 'data' => $anggota]);
    }

    /**
     * Ambil data penduduk berdasarkan NIK (AJAX).
     * NIK di luar dusun Kasun yang login ditolak.
     */
    public function getPendudukByNik(Request $request)
    {
        $namaDusun = $this->getNamaDusunKadusLogin();

        $nik = $request->nik;
        $penduduk = master_penduduk::where('nik', $nik)->first();

        if (!$penduduk) {
            return response()->json(['status' => 'error', 'message' => 'Penduduk tidak ditemukan.'], 404);
        }

        // Ambil info KK
        $kk = DB::table('master_kartukeluargas')->where('no_kk', $penduduk->no_kk)->first();
        if ($kk && !empty($kk->dusun) && !SuratNumberService::dusunMatch($kk->dusun, $namaDusun)) {
            return response()->json(['status' => 'error', 'message' => 'Penduduk bukan dari dusun Anda.'], 403);
        }

        return response()->json([
            'status'           => 'success',
            'nik'              => $penduduk->nik,
            'nama_lengkap'     => $penduduk->nama_lengkap,
            'no_kk'            => $penduduk->no_kk,
            'jenis_kelamin'    => $penduduk->jenis_kelamin,
            'tempat_lahir'     => $penduduk->tempat_lahir,
            'tanggal_lahir'    => $penduduk->tanggal_lahir,
            'status_keluarga'  => $penduduk->status_keluarga,
            'alamat'           => $kk ? $kk->alamat : '-',
            'rt'               => $kk ? $kk->rt : '-',
            'rw'               => $kk ? $kk->rw : '-',
        ]);
    }

    /**
     * Simpan pengajuan surat yang dibuat oleh Kepala Dusun atas nama Warga.
     * Status langsung: 'Disetujui Kepala Dusun' -> masuk ke antrian Admin Desa.
     * Nomor registrasi digenerate backend (atomic); NIK di luar dusun Kasun ditolak.
     */
    public function store(Request $request)
    {
        $nikKadus = session('nik') ?? Auth::user()->nik;
        $dusunKadus = master_dusun::where('nik', $nikKadus)->first();
        if (!$dusunKadus) {
            return back()->withErrors(['nik' => 'Data dusun Kepala Dusun tidak ditemukan.'])->withInput();
        }

        $request->validate([
            'no_registrasi' => 'nullable|string|max:100',
            'nik'           => 'required|string|size:16|exists:master_penduduks,nik',
            'id_surat'      => 'required|string|exists:master_surat,id_surat',
            'keperluan'     => 'required|string|max:500',
            'foto'          => 'nullable|array|max:9',
            'foto.*'        => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        ], [
            'nik.required'           => 'Warga wajib dipilih.',
            'nik.exists'             => 'NIK warga tidak valid atau tidak terdaftar.',
            'id_surat.required'      => 'Jenis surat wajib dipilih.',
            'keperluan.required'     => 'Keperluan surat wajib diisi.',
        ]);

        // Validasi backend: NIK harus dari dusun Kasun yang login.
        $wargaDusun = SuratNumberService::kkDusunForNik($request->nik);
        if (!empty($wargaDusun) && !SuratNumberService::dusunMatch($wargaDusun, $dusunKadus->nama_dusun)) {
            return back()->withErrors(['nik' => 'Penduduk yang dipilih bukan warga ' . $dusunKadus->nama_dusun . '.'])->withInput();
        }

        $nomorDusun = SuratNumberService::dusunCodeForWargaNik($request->nik)
            ?? SuratNumberService::getKodeDusunByName($dusunKadus->nama_dusun)
            ?? str_pad((string) $dusunKadus->id_dusun, 2, '0', STR_PAD_LEFT);

        try {
            $noRegistrasi = SuratNumberService::allocateNoRegistrasi($nomorDusun);
        } catch (\Throwable $e) {
            report($e);
            $maxNum = SuratNumberService::maxRegistrasi((int) date('Y'), (int) date('n'));
            $noRegistrasi = SuratNumberService::formatRegistrasi($maxNum + 1, $nomorDusun);
        }

        $data = [
            'no_registrasi'    => $noRegistrasi,
            'nik'              => $request->nik,
            'id_surat'         => $request->id_surat,
            'keperluan'        => $request->keperluan,
            'status'           => 'Disetujui Kepala Dusun',
            'tanggal_diajukan' => Carbon::now()->toDateString(),
        ];


        // Upload foto (maks 9)
        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $index => $file) {
                if ($index >= 9) break;
                $fotoKey        = 'foto' . ($index + 1);
                $path           = $file->store('pengajuan_kadus', 'public');
                $data[$fotoKey] = 'storage/' . $path;
            }
        }

        master_pengajuan::create($data);

        return redirect()->route('kadus.suratselesai.index')
            ->with('success', 'Pengajuan surat berhasil dibuat dan langsung masuk ke antrian Admin Desa. Nomor registrasi: ' . $noRegistrasi);
    }

    /* ======================== dusun scope helpers ======================== */

    private function getNamaDusunKadusLogin(): ?string
    {
        $nikKadus = session('nik') ?? Auth::user()->nik;

        return SuratNumberService::dusunNameForKadus($nikKadus);
    }

    /**
     * Query penduduk yang join KK dan terfilter dusun Kasun (di database).
     */
    private function pendudukQueryForKadus(?string $namaDusun)
    {
        $query = master_penduduk::query()
            ->join('master_kartukeluargas', 'master_penduduks.no_kk', '=', 'master_kartukeluargas.no_kk');

        $this->applyDusunFilter($query, $namaDusun, 'master_kartukeluargas.dusun');

        return $query;
    }

    /**
     * Terapkan filter dusun pada query builder (semantik sama dengan
     * filter surat masuk: sama persis atau LIKE, case-insensitive).
     */
    private function applyDusunFilter($query, ?string $namaDusun, string $column)
    {
        if (empty($namaDusun)) {
            // Tanpa identitas dusun: jangan tampilkan siapa pun (aman),
            // controller pemanggil sudah abort/validasi sebelumnya.
            return $query->whereRaw('1 = 0');
        }

        $clean = strtolower(trim((string) $namaDusun));

        return $query->where(function ($q) use ($column, $clean, $namaDusun) {
            $q->whereRaw('LOWER(TRIM(' . $column . ')) = ?', [$clean])
                ->orWhere($column, 'LIKE', '%' . $namaDusun . '%')
                ->orWhere($column, 'LIKE', '%' . $clean . '%');
        });
    }
}
