<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\master_pengajuan;
use App\Models\master_surat;
use App\Services\FcmService;
use App\Services\SuratNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PengajuanControllerMobile extends Controller
{
    /**
     * Buat pengajuan surat baru oleh user yang sedang login.
     * NIK diambil dari token Sanctum — tidak bisa di-spoof via request body.
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'id_surat'        => 'required|string|exists:master_surat,id_surat',
                'keterangan'      => 'required|string|max:255',
                'tanggal_diajukan'=> 'required|date',
                'foto1'           => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto2'           => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto3'           => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto4'           => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto5'           => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto6'           => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto7'           => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
                'foto8'           => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
            ], [
                'id_surat.required'         => 'Jenis surat wajib dipilih.',
                'id_surat.exists'           => 'Jenis surat tidak valid.',
                'keterangan.required'       => 'Keterangan/keperluan wajib diisi.',
                'keterangan.max'            => 'Keterangan maksimal 255 karakter.',
                'tanggal_diajukan.required' => 'Tanggal pengajuan wajib diisi.',
                'tanggal_diajukan.date'     => 'Format tanggal tidak valid.',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => collect($e->errors())->flatten()->first(),
                'errors'  => $e->errors(),
            ], 422);
        }

        // NIK diambil dari token — tidak bisa di-spoof
        $nik = $request->user()->nik;

        // Cek apakah sudah ada pengajuan aktif untuk surat yang sama
        $existing = master_pengajuan::where('id_surat', $request->id_surat)
            ->where('nik', $nik)
            ->whereNotIn('status', ['Ditolak', 'Selesai'])
            ->first();

        if ($existing) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda telah mengajukan surat ini dan masih dalam proses verifikasi.',
            ], 409);
        }

        // Validasi berkas persyaratan wajib sesuai konfigurasi master_surat
        $surat = master_surat::where('id_surat', $request->id_surat)->first();
        if ($surat) {
            for ($i = 1; $i <= 8; $i++) {
                $field = 'berkas' . $i;
                $namaBerkas = $surat->$field;
                if (!empty($namaBerkas) && $namaBerkas !== '-') {
                    if (!$request->hasFile('foto' . $i)) {
                        return response()->json([
                            'status'  => 'error',
                            'message' => "Berkas persyaratan '{$namaBerkas}' (foto {$i}) wajib diunggah.",
                        ], 422);
                    }
                }
            }
        }

        // Simpan file foto langsung ke slot foto1 .. foto8 sesuai berkas persyaratan & lampiran
        $fotoPaths = [];
        for ($i = 1; $i <= 8; $i++) {
            if ($request->hasFile('foto' . $i)) {
                $file = $request->file('foto' . $i);
                $filename = 'foto' . $i . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('foto_pengajuan', $filename, 'public');
                $fotoPaths['foto' . $i] = 'storage/' . $path;
            } elseif ($request->hasFile('bukti' . $i)) {
                $file = $request->file('bukti' . $i);
                $filename = 'foto' . $i . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('foto_pengajuan', $filename, 'public');
                $fotoPaths['foto' . $i] = 'storage/' . $path;
            } else {
                $fotoPaths['foto' . $i] = null;
            }
        }

        $pengajuan = DB::transaction(function () use ($request, $nik, $fotoPaths) {
            // Nomor registrasi digenerate backend (atomic, satu service
            // dengan Web/Kadus) agar kolom NOT NULL selalu terisi unik.
            $kodeDusun = SuratNumberService::dusunCodeForWargaNik($nik) ?? '--';

            return master_pengajuan::create([
                'id_surat'         => $request->id_surat,
                'nik'              => $nik,
                'no_registrasi'    => SuratNumberService::allocateNoRegistrasi($kodeDusun),
                'keperluan'        => $request->keterangan,
                'tanggal_diajukan' => $request->tanggal_diajukan,
                'status'           => 'Diajukan',
                'foto1'            => $fotoPaths['foto1'],
                'foto2'            => $fotoPaths['foto2'],
                'foto3'            => $fotoPaths['foto3'],
                'foto4'            => $fotoPaths['foto4'],
                'foto5'            => $fotoPaths['foto5'],
                'foto6'            => $fotoPaths['foto6'],
                'foto7'            => $fotoPaths['foto7'],
                'foto8'            => $fotoPaths['foto8'],
                'file_pdf'         => '-',
            ]);
        });

        $idPengajuan = (string)($pengajuan->id_pengajuan ?? $pengajuan->id);

        // 1. Notifikasi ke Kepala Dusun (level 2)
        FcmService::sendToRole(
            2,
            'Pengajuan Surat Masuk 📩',
            "Ada pengajuan surat baru dari warga (NIK: {$nik}).",
            ['screen' => 'kadus_surat_masuk', 'id_pengajuan' => $idPengajuan]
        );

        // 2. Notifikasi konfirmasi ke Warga
        FcmService::sendToNik(
            $nik,
            'Surat Berhasil Diajukan',
            'Pengajuan surat Anda telah masuk ke sistem dan menunggu verifikasi Kepala Dusun.',
            ['screen' => 'status_diajukan', 'id_pengajuan' => $idPengajuan]
        );

        return response()->json([
            'status'        => 'success',
            'message'       => 'Pengajuan berhasil dikirim! Silakan tunggu proses verifikasi.',
            'id_pengajuan'  => $pengajuan->id_pengajuan,
            'no_registrasi' => $pengajuan->no_registrasi,
        ], 201);
    }
}