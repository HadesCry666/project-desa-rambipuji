<?php

namespace App\Http\Controllers\Admin;

use App\Exports\KartuKeluargaTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\KartuKeluargaImport;
use App\Imports\PendudukImport;
use App\Models\master_dusun;
use App\Models\master_kartukeluarga;
use App\Models\master_penduduk;
use Exception;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class KartuKeluargaController extends Controller
{
    // Menampilkan daftar Kartu Keluarga (satu baris per KK)
    public function index(Request $request)
    {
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

        // Jumlah anggota per KK (untuk backward compatibility jika view memakai jumlahAnggota)
        $jumlahAnggota = $master_kartukeluarga->pluck('jumlah_anggota', 'no_kk');

        // Daftar dusun untuk dropdown (dari data KK + master dusun, tanpa hardcode)
        $dusunList = master_kartukeluarga::whereNotNull('dusun')
            ->where('dusun', '!=', '')
            ->distinct()
            ->orderBy('dusun')
            ->pluck('dusun')
            ->merge(
                master_dusun::orderBy('nama_dusun')->pluck('nama_dusun')
            )
            ->unique()
            ->values();

        return view('admin.master_kartukeluarga.index', compact('master_kartukeluarga', 'jumlahAnggota', 'dusunList'));
    }

    // Halaman detail Kartu Keluarga + daftar anggota (eager loading, tanpa N+1)
    public function show($no_kk)
    {
        $kk = master_kartukeluarga::with(['anggotas' => function ($q) {
            $q->orderByRaw("FIELD(status_keluarga, 'KEPALA KELUARGA', 'Kepala Keluarga', 'SUAMI', 'ISTRI', 'ANAK', 'MENANTU', 'ORANG TUA', 'MERTUA', 'PEMBANTU', 'FAMILI LAIN')");
        }])->where('no_kk', $no_kk)->first();

        if (!$kk) {
            return redirect()->route('kartukeluarga.view')->with('error', 'Data kartu keluarga tidak ditemukan.');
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

        return view('admin.master_kartukeluarga.show', compact('kk', 'kepala', 'totalAnggota', 'totalLaki', 'totalPerempuan'));
    }

    // Unduh template Excel import Master KK
    public function templateKk()
    {
        return Excel::download(new KartuKeluargaTemplateExport(), 'template_master_kk.xlsx');
    }

    // Import Excel khusus Master KK
    public function importKk(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:5120',
        ], [
            'file.required' => 'File Excel wajib dipilih.',
            'file.mimes' => 'File harus berformat xlsx, xls, atau csv.',
        ]);

        try {
            $import = new KartuKeluargaImport();
            Excel::import($import, $request->file('file'));

            $inserted = $import->getInserted();
            $skipped = $import->getSkipped();
            $errors = $import->getErrors();

            if (!empty($errors)) {
                return redirect()->back()->with('import_errors', $errors);
            }

            $message = "Import selesai: {$inserted} data kartu keluarga berhasil ditambahkan.";
            if (!empty($skipped)) {
                $message .= ' ' . count($skipped) . ' data duplikat dilewati.';

                return redirect()->back()
                    ->with('success', $message)
                    ->with('import_skipped', $skipped);
            }

            return redirect()->back()->with('success', $message);
        } catch (\Exception $e) {
            return redirect()->back()->with('import_errors', ['Import gagal diproses. Pastikan struktur kolom sesuai template: ' . $e->getMessage()]);
        }
    }

    // Data KK JSON untuk form/komponen lain
    public function getDataKK($no_kk)
    {
        $kk = master_kartukeluarga::with('anggotas')->where('no_kk', $no_kk)->first();
        if (!$kk) {
            return response()->json(['message' => 'Data KK tidak ditemukan'], 404);
        }
        return response()->json($kk);
    }

    // Tambah data KK + Kepala Keluarga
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

        return redirect(url('admin/master_kartukeluarga'))
            ->with('success', 'Data kartu keluarga berhasil ditambahkan');
    }

    // Update data KK + Kepala Keluarga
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
            return redirect()->route('kartukeluarga.show', $request->no_kk)
                ->with('success', 'Data kartu keluarga berhasil diperbarui');
        }

        return redirect(url('admin/master_kartukeluarga'))
            ->with('success', 'Data kartu keluarga berhasil diperbarui');
    }

    // Hapus data KK beserta seluruh anggotanya
    public function delete($no_kk)
    {
        $kk = master_kartukeluarga::where('no_kk', $no_kk)->first();
        if (!$kk) {
            return redirect(url('admin/master_kartukeluarga'))->with('error', 'Data kartu keluarga tidak ditemukan.');
        }

        master_penduduk::where('no_kk', $no_kk)->delete();
        master_kartukeluarga::where('no_kk', $no_kk)->delete();

        return redirect(url('admin/master_kartukeluarga'))
            ->with('success', 'Data kartu keluarga berhasil dihapus');
    }

    // Import Excel Master KK (via PendudukImport: buat KK + anggota sekaligus)
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], [
            'file.required' => 'File Excel wajib dipilih.',
            'file.file' => 'Upload harus berupa file.',
            'file.mimes' => 'File harus berformat xlsx, xls, atau csv.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            // Tolak file kosong / hanya header (tanpa data) sebelum proses import
            $preview = Excel::toArray(new PendudukImport(), $request->file('file'));
            $firstSheet = $preview[0] ?? [];
            $nonEmptyRows = array_filter($firstSheet, function ($row) {
                foreach ((array) $row as $value) {
                    if (trim((string) $value) !== '') {
                        return true;
                    }
                }
                return false;
            });
            // Baris 1 = header, minimal 1 baris data
            if (count($nonEmptyRows) < 2) {
                return redirect()->back()->with('import_errors', ['File Excel kosong atau tidak berisi data. Pastikan file memiliki baris header dan minimal 1 baris data.']);
            }

            // Proses Import (KK + anggota via PendudukImport)
            Excel::import(new PendudukImport(), $request->file('file'));

            return redirect()->back()->with('success', 'Semua data penduduk berhasil diimport!');

        } catch (Exception $e) {
            // Tangkap Exception JSON dari PendudukImport.php
            $errors = json_decode($e->getMessage(), true);

            // Jika error berbentuk array JSON (error validasi dari import)
            if (is_array($errors)) {
                return redirect()->back()->with('import_errors', $errors);
            }

            // Jika error database/sistem biasa lainnya
            return redirect()->back()->with('import_errors', [$e->getMessage()]);
        }
    }
}