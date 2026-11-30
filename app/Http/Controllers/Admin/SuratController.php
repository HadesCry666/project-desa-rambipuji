<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\master_surat;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\TemplateSuratService;

class SuratController extends Controller
{
    public function index(Request $request)
    {
        $katakunci   = $request->katakunci ?? '';
        $jumlahbaris = 10;

        // SEARCH
        if (strlen($katakunci)) {

            $datasurat = master_surat::where(
                    'id_surat',
                    'like',
                    "%{$katakunci}%"
                )
                ->orWhere(
                    'kode_surat',
                    'like',
                    "%{$katakunci}%"
                )
                ->orWhere(
                    'nama_surat',
                    'like',
                    "%{$katakunci}%"
                )
                ->paginate($jumlahbaris);

        } else {

            $datasurat = master_surat::orderBy(
                    'id_surat',
                    'asc'
                )
                ->paginate($jumlahbaris);
        }

        $placeholders = class_exists(TemplateSuratService::class)
            ? TemplateSuratService::getAvailablePlaceholders()
            : [];

        return view(
            'admin.master_surat.index',
            compact(
                'datasurat',
                'placeholders'
            )
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode_surat' => 'required|string|max:50',
            'nama_surat' => 'required|string|max:255|unique:master_surat,nama_surat',
            'judul_surat' => 'nullable|string|max:150',
            'kalimat_pembuka' => 'nullable|string',
            'isi_surat' => 'nullable|string',
            'kalimat_penutup' => 'nullable|string',
            'keterangan' => 'nullable|string',
            'slug' => 'nullable|string',
        ], [
            'kode_surat.required' => 'Kode Surat wajib diisi.',
            'nama_surat.required' => 'Nama Surat wajib diisi.',
            'nama_surat.unique'   => 'Nama Surat sudah ada.',
        ]);

        try {
            // Auto generate slug jika kosong
            $slug = !empty($request->slug) ? Str::slug($request->slug) : Str::slug($request->nama_surat);
            // Default keterangan jika kosong
            $keterangan = !empty($request->keterangan) ? $request->keterangan : ($request->nama_surat ?? '-');

            $data = [
                'kode_surat' => trim($request->kode_surat),
                'nama_surat' => $request->nama_surat,
                'keterangan' => $keterangan,
                'slug'       => $slug,
                'berkas1'    => $request->berkas1,
                'berkas2'    => $request->berkas2,
                'berkas3'    => $request->berkas3,
                'berkas4'    => $request->berkas4,
                'berkas5'    => $request->berkas5,
                'berkas6'    => $request->berkas6,
                'berkas7'    => $request->berkas7,
                'berkas8'    => $request->berkas8,
                'berkas9'    => $request->berkas9 ?? null,
            ];

            // Cek kompatibilitas kolom database: masukkan field template hanya jika kolomnya ada di tabel master_surat
            if (Schema::hasColumn('master_surat', 'judul_surat')) {
                $data['judul_surat'] = $request->judul_surat;
            }
            if (Schema::hasColumn('master_surat', 'kalimat_pembuka')) {
                $data['kalimat_pembuka'] = $request->kalimat_pembuka;
            }
            if (Schema::hasColumn('master_surat', 'isi_surat')) {
                $data['isi_surat'] = $request->isi_surat;
            }
            if (Schema::hasColumn('master_surat', 'kalimat_penutup')) {
                $data['kalimat_penutup'] = $request->kalimat_penutup;
            }

            master_surat::create($data);

            return redirect()
                ->route('mastersurat.index')
                ->with(
                    'success',
                    'Data surat berhasil ditambahkan'
                );
        } catch (\Throwable $e) {
            Log::error('Error store master_surat: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan surat: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id_surat)
    {
        $surat = master_surat::where(
            'id_surat',
            $id_surat
        )->firstOrFail();

        $request->validate([
            'kode_surat' => 'required|string|max:50',
            'nama_surat' => [
                'required',
                'string',
                'max:255',
                Rule::unique('master_surat', 'nama_surat')->ignore($id_surat, 'id_surat'),
            ],
            'judul_surat' => 'nullable|string|max:150',
            'kalimat_pembuka' => 'nullable|string',
            'isi_surat' => 'nullable|string',
            'kalimat_penutup' => 'nullable|string',
            'keterangan' => 'nullable|string',
            'slug' => 'nullable|string',
        ], [
            'kode_surat.required' => 'Kode Surat wajib diisi.',
            'nama_surat.required' => 'Nama Surat wajib diisi.',
            'nama_surat.unique'   => 'Nama Surat sudah digunakan oleh surat lain.',
        ]);

        try {
            $slug = !empty($request->slug) ? Str::slug($request->slug) : Str::slug($request->nama_surat);
            $keterangan = !empty($request->keterangan) ? $request->keterangan : ($surat->keterangan ?? $request->nama_surat);

            $data = [
                'kode_surat' => trim($request->kode_surat),
                'nama_surat' => $request->nama_surat,
                'keterangan' => $keterangan,
                'slug'       => $slug,
                'berkas1'    => $request->berkas1,
                'berkas2'    => $request->berkas2,
                'berkas3'    => $request->berkas3,
                'berkas4'    => $request->berkas4,
                'berkas5'    => $request->berkas5,
                'berkas6'    => $request->berkas6,
                'berkas7'    => $request->berkas7,
                'berkas8'    => $request->berkas8,
                'berkas9'    => $request->berkas9 ?? null,
            ];

            if (Schema::hasColumn('master_surat', 'judul_surat')) {
                $data['judul_surat'] = $request->judul_surat;
            }
            if (Schema::hasColumn('master_surat', 'kalimat_pembuka')) {
                $data['kalimat_pembuka'] = $request->kalimat_pembuka;
            }
            if (Schema::hasColumn('master_surat', 'isi_surat')) {
                $data['isi_surat'] = $request->isi_surat;
            }
            if (Schema::hasColumn('master_surat', 'kalimat_penutup')) {
                $data['kalimat_penutup'] = $request->kalimat_penutup;
            }

            $surat->update($data);

            return redirect()
                ->route('mastersurat.index')
                ->with(
                    'success',
                    'Data surat berhasil diperbarui'
                );
        } catch (\Throwable $e) {
            Log::error('Error update master_surat: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui surat: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $surat = master_surat::findOrFail($id);

        $surat->delete();

        return redirect()
            ->route('mastersurat.index')
            ->with(
                'success',
                'Data surat berhasil dihapus'
            );
    }
}