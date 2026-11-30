<?php

namespace App\Http\Controllers\KepalaDesa;

use App\Http\Controllers\Controller;
use App\Models\master_kartukeluarga;
use App\Models\master_penduduk;
use Illuminate\Http\Request;

class KadesKartuKeluargaController extends Controller
{
    // Menampilkan daftar Kartu Keluarga (satu baris per KK, sama seperti Admin)
    public function index(Request $request)
    {
        // Struktur data disamakan dengan Admin (satu baris per KK + relasi anggota)
        // agar tampilan Master KK identik.
        $keyword = $request->katakunci;

        $query = master_kartukeluarga::withCount('anggotas as jumlah_anggota')
            ->with(['anggotas' => function ($q) {
                $q->orderByRaw("FIELD(status_keluarga, 'KEPALA KELUARGA', 'Kepala Keluarga', 'SUAMI', 'ISTRI', 'ANAK', 'MENANTU', 'ORANG TUA', 'MERTUA', 'PEMBANTU', 'FAMILI LAIN')");
            }])
            ->orderBy('master_kartukeluargas.no_kk');

        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('master_kartukeluargas.no_kk', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('master_kartukeluargas.alamat', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('master_kartukeluargas.dusun', 'LIKE', '%' . $keyword . '%')
                    ->orWhereHas('anggotas', function ($qq) use ($keyword) {
                        $qq->where('nama_lengkap', 'LIKE', '%' . $keyword . '%')
                            ->orWhere('nik', 'LIKE', '%' . $keyword . '%');
                    });
            });
        }

        $master_kartukeluarga = $query->paginate(15)->withQueryString();

        return view('kepaladesa.master_kartukeluarga.index', compact('master_kartukeluarga'));
    }

    // Halaman detail Kartu Keluarga + daftar anggota (sama seperti Admin)
    public function show($no_kk)
    {
        $kk = master_kartukeluarga::with(['anggotas' => function ($q) {
            $q->orderByRaw("FIELD(status_keluarga, 'KEPALA KELUARGA', 'Kepala Keluarga', 'SUAMI', 'ISTRI', 'ANAK', 'MENANTU', 'ORANG TUA', 'MERTUA', 'PEMBANTU', 'FAMILI LAIN')");
        }])->where('no_kk', $no_kk)->first();

        if (!$kk) {
            return redirect()->route('kades.kartukeluarga.index')->with('error', 'Data kartu keluarga tidak ditemukan.');
        }

        $anggotaCollection = $kk->anggotas ?? collect();

        $kepala = $anggotaCollection->first(function ($p) {
            return stripos((string) ($p->status_keluarga ?? ''), 'kepala keluarga') !== false;
        }) ?? $anggotaCollection->first();

        $totalAnggota = $anggotaCollection->count();
        $totalLaki = $anggotaCollection->filter(function ($p) {
            return in_array(strtolower(trim((string) ($p->jenis_kelamin ?? ''))), ['laki-laki', 'laki - laki', 'l']);
        })->count();
        $totalPerempuan = $anggotaCollection->filter(function ($p) {
            return in_array(strtolower(trim((string) ($p->jenis_kelamin ?? ''))), ['perempuan', 'p']);
        })->count();

        return view('kepaladesa.master_kartukeluarga.show', compact('kk', 'kepala', 'totalAnggota', 'totalLaki', 'totalPerempuan'));
    }

    // Tambah data KK + Kepala Keluarga (sama seperti Admin)
    public function masuk(Request $request)
    {
        $request->validate([
            'no_kk' => 'required|digits:16|numeric|unique:master_kartukeluargas,no_kk',
            'alamat' => 'required',
            'dusun' => 'required|string|max:50',
            'rt' => 'required|numeric',
            'rw' => 'required|numeric',
            'desa' => 'required',
            'kecamatan' => 'required',
            'kode_pos' => 'required|numeric',
            'kabupaten' => 'required',
            'provinsi' => 'required',
            'nik' => 'nullable|numeric|digits:16|unique:master_penduduks,nik',
            'nama_lengkap' => 'nullable|string|max:50',
        ], [
            'no_kk.required' => 'Nomor KK wajib diisi',
            'no_kk.digits' => 'Nomor KK harus 16 digit',
            'no_kk.unique' => 'Nomor KK sudah digunakan',
            'dusun.required' => 'Dusun wajib dipilih',
            'nik.digits' => 'NIK harus 16 digit',
            'nik.unique' => 'NIK sudah digunakan',
        ]);

        // Simpan KK
        $master_kartukeluarga = master_kartukeluarga::create([
            'no_kk' => $request->no_kk,
            'alamat' => $request->alamat,
            'dusun' => $request->dusun,
            'rt' => $request->rt,
            'rw' => $request->rw,
            'desa' => $request->desa,
            'kecamatan' => $request->kecamatan,
            'kode_pos' => $request->kode_pos,
            'kabupaten' => $request->kabupaten,
            'provinsi' => $request->provinsi,
        ]);

        // Simpan kepala keluarga jika NIK diisi
        if ($request->filled('nik')) {
            master_penduduk::create([
                'no_kk' => $master_kartukeluarga->no_kk,
                'nama_lengkap' => $request->nama_lengkap ?? 'Kepala Keluarga',
                'nik' => $request->nik,
                'status_keluarga' => 'KEPALA KELUARGA'
            ]);
        }

        return redirect()->route('kades.kartukeluarga.index')
            ->with('success', 'Data kartu keluarga berhasil ditambahkan');
    }

    // Update data KK + Kepala Keluarga (sama seperti Admin)
    public function update(Request $request, $no_kk_lama)
    {
        $request->validate([
            'no_kk' => 'required|digits:16',
            'alamat' => 'required',
            'dusun' => 'required|string|max:50',
            'rt' => 'required|numeric',
            'rw' => 'required|numeric',
            'desa' => 'required',
            'kecamatan' => 'required',
            'kode_pos' => 'required|numeric',
            'kabupaten' => 'required',
            'provinsi' => 'required',
            'nik' => 'nullable|digits:16',
            'nama_lengkap' => 'nullable|string|max:50'
        ], [
            'no_kk.required' => 'Nomor KK wajib diisi',
            'dusun.required' => 'Dusun wajib dipilih',
        ]);

        $pendudukLama = master_penduduk::where('no_kk', $no_kk_lama)
            ->where(function ($q) {
                $q->where('status_keluarga', 'LIKE', '%KEPALA KELUARGA%')
                  ->orWhere('status_keluarga', 'LIKE', '%Kepala Keluarga%');
            })
            ->first();

        if (!$pendudukLama) {
            $pendudukLama = master_penduduk::where('no_kk', $no_kk_lama)->first();
        }

        // CEK NIK
        if ($request->filled('nik') && $pendudukLama && $request->nik != $pendudukLama->nik) {
            $cekNik = master_penduduk::where('nik', $request->nik)->exists();
            if ($cekNik) {
                return back()->withErrors([
                    'nik' => 'NIK sudah digunakan'
                ])->withInput();
            }
        }

        // CEK KK
        if ($request->no_kk != $no_kk_lama) {
            $cekKK = master_kartukeluarga::where('no_kk', $request->no_kk)->exists();
            if ($cekKK) {
                return back()->withErrors([
                    'no_kk' => 'Nomor KK sudah digunakan'
                ])->withInput();
            }
        }

        // Update KK
        master_kartukeluarga::where('no_kk', $no_kk_lama)->update([
            'no_kk' => $request->no_kk,
            'alamat' => $request->alamat,
            'dusun' => $request->dusun,
            'rt' => $request->rt,
            'rw' => $request->rw,
            'desa' => $request->desa,
            'kecamatan' => $request->kecamatan,
            'kode_pos' => $request->kode_pos,
            'kabupaten' => $request->kabupaten,
            'provinsi' => $request->provinsi
        ]);

        // Update semua penduduk jika no_kk berubah
        if ($request->no_kk != $no_kk_lama) {
            master_penduduk::where('no_kk', $no_kk_lama)->update([
                'no_kk' => $request->no_kk
            ]);
        }

        // Update kepala keluarga jika data diisi
        if ($request->filled('nik') && $pendudukLama) {
            master_penduduk::where('nik', $pendudukLama->nik)->update([
                'nik' => $request->nik,
                'nama_lengkap' => $request->nama_lengkap ?? $pendudukLama->nama_lengkap
            ]);
        }

        if ($request->input('from') === 'show') {
            return redirect()->route('kades.kartukeluarga.show', $request->no_kk)
                ->with('success', 'Data kartu keluarga berhasil diperbarui');
        }

        return redirect()->route('kades.kartukeluarga.index')
            ->with('success', 'Data kartu keluarga berhasil diperbarui');
    }

    // Hapus data KK beserta seluruh anggotanya (sama seperti Admin)
    public function delete($no_kk)
    {
        $kk = master_kartukeluarga::where('no_kk', $no_kk)->first();
        if (!$kk) {
            return redirect()->route('kades.kartukeluarga.index')->with('error', 'Data kartu keluarga tidak ditemukan.');
        }

        master_penduduk::where('no_kk', $no_kk)->delete();
        master_kartukeluarga::where('no_kk', $no_kk)->delete();

        return redirect()->route('kades.kartukeluarga.index')
            ->with('success', 'Data kartu keluarga berhasil dihapus');
    }
}
