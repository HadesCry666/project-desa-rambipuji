<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\master_pengaduan;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class PengaduanControllerMobile extends Controller
{
    /**
     * Ambil daftar pengaduan milik warga yang sedang login (berdasarkan NIK dari token).
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $nik = $user ? $user->nik : null;

            if (!$nik) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'User tidak teridentifikasi.',
                ], 401);
            }

            $pengaduan = DB::table('master_pengaduan')
                ->leftJoin('master_penduduks', 'master_pengaduan.nik', '=', 'master_penduduks.nik')
                ->where('master_pengaduan.nik', $nik)
                ->select(
                    'master_pengaduan.id',
                    'master_pengaduan.nik',
                    'master_penduduks.nama_lengkap AS nama_pemohon',
                    'master_pengaduan.kategori',
                    'master_pengaduan.ulasan',
                    'master_pengaduan.foto1',
                    'master_pengaduan.feedback AS feedback_admin',
                    'master_pengaduan.created_at',
                    'master_pengaduan.updated_at'
                )
                ->orderBy('master_pengaduan.created_at', 'desc')
                ->get()
                ->map(function ($item) {
                    return [
                        'id'             => $item->id,
                        'nik'            => $item->nik,
                        'nama_pemohon'   => $item->nama_pemohon ?? 'Warga',
                        'kategori'       => $item->kategori,
                        'ulasan'         => $item->ulasan,
                        'foto1_url'      => $item->foto1 ? asset('storage/' . $item->foto1) : null,
                        'feedback_admin' => $item->feedback_admin,
                        'is_responded'   => !empty($item->feedback_admin),
                        'created_at'     => $item->created_at,
                        'updated_at'     => $item->updated_at,
                    ];
                });

            return response()->json([
                'status' => 'success',
                'total'  => $pengaduan->count(),
                'data'   => $pengaduan,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memuat pengaduan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Detail satu pengaduan (hanya milik user yang sedang login).
     */
    public function show(Request $request, $id)
    {
        try {
            $user = $request->user();
            $nik  = $user ? $user->nik : null;

            if (!$nik) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'User tidak teridentifikasi.',
                ], 401);
            }

            $item = DB::table('master_pengaduan')
                ->leftJoin('master_penduduks', 'master_pengaduan.nik', '=', 'master_penduduks.nik')
                ->where('master_pengaduan.id', $id)
                ->where('master_pengaduan.nik', $nik)
                ->select(
                    'master_pengaduan.id',
                    'master_pengaduan.nik',
                    'master_penduduks.nama_lengkap AS nama_pemohon',
                    'master_pengaduan.kategori',
                    'master_pengaduan.ulasan',
                    'master_pengaduan.foto1',
                    'master_pengaduan.feedback AS feedback_admin',
                    'master_pengaduan.created_at',
                    'master_pengaduan.updated_at'
                )
                ->first();

            if (!$item) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Pengaduan tidak ditemukan.',
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'id'             => $item->id,
                    'nik'            => $item->nik,
                    'nama_pemohon'   => $item->nama_pemohon ?? 'Warga',
                    'kategori'       => $item->kategori,
                    'ulasan'         => $item->ulasan,
                    'foto1_url'      => $item->foto1 ? asset('storage/' . $item->foto1) : null,
                    'feedback_admin' => $item->feedback_admin,
                    'is_responded'   => !empty($item->feedback_admin),
                    'created_at'     => $item->created_at,
                    'updated_at'     => $item->updated_at,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memuat detail pengaduan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Kirim pengaduan baru oleh user yang sedang login.
     * NIK diambil dari token Sanctum — tidak bisa di-spoof via request body.
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'ulasan'   => 'required|string|max:1000',
                'foto1'    => 'required|image|mimes:jpg,jpeg,png|max:5120',
                'kategori' => 'required|string|in:Infrastruktur,Pelayanan,Keamanan,Lingkungan,Lainnya',
            ], [
                'ulasan.required'   => 'Isi pengaduan wajib diisi.',
                'ulasan.max'        => 'Isi pengaduan maksimal 1000 karakter.',
                'foto1.required'    => 'Foto bukti pengaduan wajib diunggah minimal 1 foto.',
                'foto1.image'       => 'File harus berupa gambar.',
                'foto1.mimes'       => 'Format gambar harus JPG, JPEG, atau PNG.',
                'foto1.max'         => 'Ukuran foto maksimal 5MB.',
                'kategori.required' => 'Kategori pengaduan wajib dipilih.',
                'kategori.in'       => 'Kategori tidak valid. Pilihan: Infrastruktur, Pelayanan, Keamanan, Lingkungan, Lainnya.',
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

        $foto1Path = null;
        if ($request->hasFile('foto1')) {
            $foto1Path = $request->file('foto1')->store('pengaduan_foto', 'public');
        }

        $data = master_pengaduan::create([
            'nik'      => $nik,
            'ulasan'   => $request->ulasan,
            'foto1'    => $foto1Path,
            'kategori' => $request->kategori,
            'feedback' => null,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengaduan berhasil dikirim. Kami akan segera menindaklanjuti.',
            'data'    => [
                'id'       => $data->id,
                'kategori' => $data->kategori,
                'ulasan'   => $data->ulasan,
            ],
        ], 201);
    }

    /**
     * Edit pengaduan milik warga (hanya jika belum direspons oleh admin).
     */
    public function update(Request $request, $id)
    {
        $nik  = $request->user()->nik;
        $item = master_pengaduan::where('id', $id)->where('nik', $nik)->first();

        if (!$item) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pengaduan tidak ditemukan.',
            ], 404);
        }

        if (!empty($item->feedback)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pengaduan yang sudah direspons tidak dapat diedit.',
            ], 403);
        }

        try {
            $request->validate([
                'ulasan'   => 'sometimes|required|string|max:1000',
                'foto1'    => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
                'kategori' => 'sometimes|required|string|in:Infrastruktur,Pelayanan,Keamanan,Lingkungan,Lainnya',
            ], [
                'ulasan.required'   => 'Isi pengaduan wajib diisi.',
                'ulasan.max'        => 'Isi pengaduan maksimal 1000 karakter.',
                'foto1.image'       => 'File harus berupa gambar.',
                'foto1.mimes'       => 'Format gambar harus JPG, JPEG, atau PNG.',
                'foto1.max'         => 'Ukuran foto maksimal 2MB.',
                'kategori.required' => 'Kategori pengaduan wajib dipilih.',
                'kategori.in'       => 'Kategori tidak valid.',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => collect($e->errors())->flatten()->first(),
                'errors'  => $e->errors(),
            ], 422);
        }

        if ($request->filled('ulasan')) {
            $item->ulasan = $request->ulasan;
        }
        if ($request->filled('kategori')) {
            $item->kategori = $request->kategori;
        }

        // Ganti foto jika ada file baru
        if ($request->hasFile('foto1')) {
            // Hapus foto lama
            if ($item->foto1 && Storage::disk('public')->exists($item->foto1)) {
                Storage::disk('public')->delete($item->foto1);
            }
            $item->foto1 = $request->file('foto1')->store('pengaduan_foto', 'public');
        }

        $item->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengaduan berhasil diperbarui.',
            'data'    => [
                'id'       => $item->id,
                'kategori' => $item->kategori,
                'ulasan'   => $item->ulasan,
                'foto1_url' => $item->foto1 ? asset('storage/' . $item->foto1) : null,
            ],
        ]);
    }

    /**
     * Hapus pengaduan milik warga (hanya jika belum direspons oleh admin).
     */
    public function destroy(Request $request, $id)
    {
        $nik  = $request->user()->nik;
        $item = master_pengaduan::where('id', $id)->where('nik', $nik)->first();

        if (!$item) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pengaduan tidak ditemukan.',
            ], 404);
        }

        if (!empty($item->feedback)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pengaduan yang sudah direspons tidak dapat dihapus.',
            ], 403);
        }

        // Hapus foto jika ada
        if ($item->foto1 && Storage::disk('public')->exists($item->foto1)) {
            Storage::disk('public')->delete($item->foto1);
        }

        $item->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengaduan berhasil dihapus.',
        ]);
    }
}
