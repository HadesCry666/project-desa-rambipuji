<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\master_kartukeluarga;
use App\Models\master_penduduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PendudukController extends Controller
{
    // Menampilkan daftar data dengan fitur pencarian (dioptimalkan tanpa filesort global)
    public function index(Request $request)
    {
        $query = master_penduduk::select([
            'nik',
            'nama_lengkap',
            'jenis_kelamin',
            'tempat_lahir',
            'tanggal_lahir',
            'agama',
            'pendidikan',
            'pekerjaan',
            'golongan_darah',
            'status_perkawinan',
            'status_keluarga',
            'kewarganegaraan',
            'no_kk',
        ]);

        // Jika ada filter berdasarkan no_kk
        if ($request->filled('nokk')) {
            $query->where('no_kk', $request->nokk);
        }

        // Pencarian NIK / Nama (dipertahankan bersama filter nokk)
        if ($request->filled('katakunci')) {
            $keyword = trim($request->katakunci);
            $query->where(function ($q) use ($keyword) {
                $q->where('nik', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('nama_lengkap', 'LIKE', '%' . $keyword . '%');
            });
        }

        // Optimasi sorting:
        // Jika sedang difilter per KK (3-10 baris), urutkan hierarki keluarga via FIELD().
        // Untuk index global seluruh desa (ribuan data), urutkan langsung by no_kk agar
        // database menggunakan index tanpa filesort ribuan baris.
        if ($request->filled('nokk')) {
            $query->orderByRaw("FIELD(status_keluarga, 'Kepala Keluarga', 'KEPALA KELUARGA', 'Suami', 'SUAMI', 'Istri', 'ISTRI', 'Anak', 'ANAK', 'Menantu', 'MENANTU', 'Orang Tua', 'ORANG TUA', 'Mertua', 'MERTUA', 'Pembantu', 'PEMBANTU', 'Famili lain', 'FAMILI LAIN')");
        } else {
            $query->orderBy('no_kk');
        }

        $master_penduduk = $query->paginate(10)->withQueryString();

        // Konteks KK saat difilter per KK (halaman Anggota Keluarga)
        $kk = null;
        if ($request->filled('nokk')) {
            $kk = master_kartukeluarga::where('no_kk', $request->nokk)->first();
        }

        return view('admin.master_penduduk.index', compact('master_penduduk', 'kk'));
    }

    // Halaman detail penduduk + data KK-nya (eager loading)
    public function show($nik)
    {
        $penduduk = master_penduduk::with(['kartuKeluarga', 'akun'])->where('nik', $nik)->first();

        if (!$penduduk) {
            return redirect()->to('admin/master_penduduk')->with('error', 'Data penduduk tidak ditemukan.');
        }

        $kepala = null;
        if ($penduduk->kartuKeluarga) {
            $kepala = master_penduduk::where('no_kk', $penduduk->no_kk)
                ->where(function ($q) {
                    $q->where('status_keluarga', 'LIKE', '%KEPALA KELUARGA%')
                      ->orWhere('status_keluarga', 'LIKE', '%Kepala Keluarga%');
                })
                ->first();
        }
        $kepalaNama = $kepala ? $kepala->nama_lengkap : null;

        // Eager load anggota keluarga lainnya dalam KK yang sama
        $anggotaLain = collect();
        if ($penduduk->no_kk) {
            $anggotaLain = master_penduduk::where('no_kk', $penduduk->no_kk)
                ->where('nik', '!=', $penduduk->nik)
                ->orderByRaw("FIELD(status_keluarga, 'KEPALA KELUARGA', 'Kepala Keluarga', 'SUAMI', 'ISTRI', 'ANAK', 'MENANTU', 'ORANG TUA', 'MERTUA', 'PEMBANTU', 'FAMILI LAIN')")
                ->get();
        }

        return view('admin.master_penduduk.show', compact('penduduk', 'kepala', 'kepalaNama', 'anggotaLain'));
    }

    // Menampilkan form tambah data
    public function tambah()
    {
        return view('admin.master_penduduk.tambah');
    }

    // Memasukkan data baru ke dalam master_penduduks
    public function masuk(Request $request)
    {
        $request->validate([
            'nik' => 'required|digits:16|numeric|unique:master_penduduks,nik',
            'nama_lengkap' => 'required|string|max:50',
            'jenis_kelamin' => 'required',
            'tempat_lahir' => 'required',
            'tanggal_lahir' => 'required|date',
            'agama' => 'required',
            'pendidikan' => 'required',
            'pekerjaan' => 'required',
            'golongan_darah' => 'nullable',
            'status_perkawinan' => 'required',
            'status_keluarga' => 'required',
            'kewarganegaraan' => 'required',
            'no_kk' => 'required|digits:16|exists:master_kartukeluargas,no_kk',
        ], [
            'nik.required' => 'NIK wajib diisi',
            'nik.digits' => 'NIK harus 16 digit',
            'nik.unique' => 'NIK sudah digunakan',
            'no_kk.required' => 'Nomor KK wajib diisi',
            'no_kk.exists' => 'Nomor KK tidak ditemukan dalam database',
        ]);

        $data = $request->all();
        // Hanya simpan field yang benar-benar ada di tabel master_penduduks
        $existingColumns = array_flip(Schema::getColumnListing('master_penduduks'));
        $data = array_intersect_key($data, $existingColumns);

        master_penduduk::create($data);

        $redirect = 'admin/master_penduduk';
        if ($request->filled('no_kk')) {
            $redirect .= '?nokk=' . $request->no_kk;
        }

        return redirect()->to($redirect)
            ->with('success', 'Anggota keluarga berhasil ditambahkan.');
    }

    // Mengupdate data berdasarkan NIK
    public function update(Request $request, $nik_lama)
    {
        $pendudukLama = master_penduduk::find($nik_lama);

        if (!$pendudukLama) {
            return redirect()->back()->with('error', 'Data penduduk tidak ditemukan.');
        }

        $request->validate([
            'nik' => 'required|digits:16|unique:master_penduduks,nik,' . $pendudukLama->nik . ',nik',
            'nama_lengkap' => 'required|string|max:50',
            'jenis_kelamin' => 'nullable|string|max:15',
            'tempat_lahir' => 'nullable|string|max:30',
            'tanggal_lahir' => 'nullable|date',
            'agama' => 'nullable|string|max:20',
            'pendidikan' => 'nullable|string|max:50',
            'pekerjaan' => 'nullable|string|max:50',
            'golongan_darah' => 'nullable|string|max:3',
            'status_perkawinan' => 'nullable|string|max:20',
            'status_keluarga' => 'nullable|string|max:20',
            'kewarganegaraan' => 'nullable|string|max:5',
        ]);

        $no_kk = $request->no_kk ?? $pendudukLama->no_kk;

        $updateData = $request->all();
        // Hanya update field yang benar-benar ada di tabel master_penduduks
        $existingColumns = array_flip(Schema::getColumnListing('master_penduduks'));
        unset($existingColumns['created_at']);
        $updateData = array_intersect_key($updateData, $existingColumns);

        master_penduduk::where('nik', $nik_lama)->update($updateData);

        if ($request->input('from') === 'detail_kk' && $no_kk) {
            return redirect()->route('kartukeluarga.show', $no_kk)->with('success', 'Data penduduk berhasil diperbarui');
        }

        if ($request->input('from') === 'detail_penduduk') {
            return redirect()->route('penduduk.show', $request->nik)->with('success', 'Data penduduk berhasil diperbarui');
        }

        return redirect()->to('admin/master_penduduk?nokk=' . $no_kk)->with('success', 'Data penduduk berhasil diperbarui');
    }

    // Menghapus data berdasarkan NIK
    public function delete(Request $request, $nik)
    {
        $penduduk = master_penduduk::where('nik', $nik)->first();

        if (!$penduduk) {
            return redirect()->back()->with('error', 'Data tidak ditemukan.');
        }

        $no_kk = $penduduk->no_kk;

        $penduduk->delete();

        if ($request->input('from') === 'detail_kk' && $no_kk) {
            return redirect()->route('kartukeluarga.show', $no_kk)->with('success', 'Data penduduk berhasil dihapus.');
        }

        if ($no_kk) {
            return redirect()->to('admin/master_penduduk?nokk=' . $no_kk)->with('success', 'Data penduduk berhasil dihapus.');
        }

        return redirect()->to('admin/master_penduduk')->with('success', 'Data penduduk berhasil dihapus.');
    }
}
