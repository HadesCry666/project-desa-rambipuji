<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\master_akun;
use App\Models\master_dusun;
use App\Models\master_penduduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AkunKadusController extends Controller
{
    
    public function index(Request $request)
{
    $katakunci = $request->katakunci ?? '';
    $jumlahbaris = 10;

    $query = DB::table('master_akun')
        ->leftJoin('master_penduduks', 'master_akun.nik', '=', 'master_penduduks.nik')
        ->leftJoin( 'master_dusun', 'master_akun.nik', '=', 'master_dusun.nik')
        ->select('master_akun.*', 'master_penduduks.nama_lengkap', 'master_dusun.nama_dusun as dusun')
        ->where('master_akun.level', 2);

    if (!empty($katakunci)) {
        $query->where(function ($q) use ($katakunci) {
            $q->where('master_akun.nik', 'like', "%{$katakunci}%")
            ->orWhere('master_akun.email', 'like', "%{$katakunci}%")
            ->orWhere('master_akun.no_hp', 'like', "%{$katakunci}%")
            ->orWhere('master_penduduks.nama_lengkap', 'like', "%{$katakunci}%")
            ->orWhere('master_dusun.nama_dusun', 'like',"%{$katakunci}%");
        });
    }

    $dataakun = $query
        ->orderBy('master_akun.id', 'desc')->paginate($jumlahbaris)
        ->withQueryString();

    $datapenduduk = master_penduduk::with('akun')->orderBy('nama_lengkap')->get();
    $datadusun = master_dusun::orderBy('nama_dusun')->get();

    return view('admin.master_akun.kepala_dusun', compact('dataakun', 'datapenduduk', 'datadusun'));
}

    public function store(Request $request)
    {
        // Cek apakah NIK ini sudah memiliki akun di master_akun
        $existingAkun = master_akun::where('nik', $request->nik)->first();

        $request->validate([
            'nik'        => 'required|string|exists:master_penduduks,nik',
            'nama_dusun' => 'required|string|max:100',
            'email'      => [
                'required',
                'email',
                Rule::unique('master_akun', 'email')->ignore($existingAkun?->id),
            ],
            'no_hp'      => [
                'required',
                'string',
                'max:15',
                Rule::unique('master_akun', 'no_hp')->ignore($existingAkun?->id),
            ],
            'password'   => 'nullable|string|min:6',
        ], [
            'nik.required'       => 'NIK Kepala Dusun wajib dipilih.',
            'nik.exists'         => 'NIK tidak terdaftar dalam data penduduk.',
            'email.required'     => 'Email wajib diisi.',
            'email.unique'       => 'Email sudah digunakan oleh akun lain.',
            'no_hp.required'     => 'Nomor HP wajib diisi.',
            'no_hp.unique'       => 'Nomor HP sudah digunakan oleh akun lain.',
            'nama_dusun.required'=> 'Nama Dusun wajib dipilih.',
            'password.min'       => 'Password minimal 6 karakter.',
        ]);

        // Cek apakah NIK ini saat ini sudah menjadi Kepala Dusun aktif di dusun lain
        $dusunLain = master_dusun::where('nik', $request->nik)
            ->where('nama_dusun', '!=', $request->nama_dusun)
            ->first();
        if ($dusunLain) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['nik' => "Penduduk ini sudah terdaftar sebagai Kepala Dusun {$dusunLain->nama_dusun}."]);
        }

        $penduduk = master_penduduk::where('nik', $request->nik)->firstOrFail();

        DB::transaction(function () use ($request, $penduduk, $existingAkun) {
            // 1. Simpan atau perbarui data akun (master_akun)
            if ($existingAkun) {
                // Jika akun sudah ada: cukup ganti levelnya menjadi 2 (Kepala Dusun) dan perbarui email/no_hp
                $dataAkun = [
                    'level' => 2, // Level 2 = Kepala Dusun
                    'email' => $request->email,
                    'no_hp' => $request->no_hp,
                ];
                // Jika password diisi, update password baru. Jika kosong, pertahankan password yang sudah ada
                if ($request->filled('password')) {
                    $dataAkun['password'] = Hash::make($request->password);
                }
                $existingAkun->update($dataAkun);
            } else {
                // Jika belum ada akun, tambahkan akun baru dengan level 2
                master_akun::create([
                    'nik'         => $request->nik,
                    'email'       => $request->email,
                    'no_hp'       => $request->no_hp,
                    'foto_profil' => 'default.png',
                    'level'       => 2, // Level 2 = Kepala Dusun
                    'password'    => Hash::make($request->filled('password') ? $request->password : 'password123'),
                ]);
            }

            // 2. Simpan atau perbarui data dusun (master_dusun)
            $dusun = master_dusun::where('nama_dusun', $request->nama_dusun)->first();
            if ($dusun) {
                // Jika dusun ini sebelumnya dipegang oleh Kasun lain yang berbeda, turunkan level Kasun lama jadi warga (level 5)
                if ($dusun->nik && $dusun->nik !== $penduduk->nik) {
                    master_akun::where('nik', $dusun->nik)->where('level', 2)->update(['level' => 5]);
                }
                $dusun->update([
                    'nik'        => $penduduk->nik,
                    'nama_kasun' => $penduduk->nama_lengkap,
                ]);
            } else {
                master_dusun::create([
                    'nama_dusun' => $request->nama_dusun,
                    'nik'        => $penduduk->nik,
                    'nama_kasun' => $penduduk->nama_lengkap,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return redirect()->route('akunkadus.index')
            ->with('success', 'Akun Kepala Dusun berhasil disimpan.');
    }

    public function update(Request $request, $id)
    {
        $akun = master_akun::findOrFail($id);
        $nikLama = $akun->nik;
        $nikBaru = $request->nik;

        // Cek target akun jika NIK berubah
        $targetAkun = ($nikLama !== $nikBaru) 
            ? master_akun::where('nik', $nikBaru)->first() 
            : $akun;

        $targetId = $targetAkun ? $targetAkun->id : $akun->id;

        $request->validate([
            'nik'      => 'required|exists:master_penduduks,nik',
            'email'    => [
                'required',
                'email',
                Rule::unique('master_akun', 'email')->ignore($targetId),
            ],
            'no_hp'    => [
                'required',
                'string',
                'max:15',
                Rule::unique('master_akun', 'no_hp')->ignore($targetId),
            ],
            'password' => 'nullable|string|min:6',
        ], [
            'nik.required'    => 'NIK wajib dipilih.',
            'nik.exists'      => 'NIK tidak ditemukan di data penduduk.',
            'email.required'  => 'Email wajib diisi.',
            'email.unique'    => 'Email sudah digunakan oleh akun lain.',
            'no_hp.required'  => 'Nomor HP wajib diisi.',
            'no_hp.unique'    => 'Nomor HP sudah digunakan oleh akun lain.',
            'password.min'    => 'Password minimal 6 karakter.',
        ]);

        $pendudukBaru = master_penduduk::where('nik', $nikBaru)->firstOrFail();

        DB::transaction(function () use ($akun, $targetAkun, $pendudukBaru, $request, $nikLama, $nikBaru) {
            if ($nikLama !== $nikBaru) {
                // Jika NIK berubah
                if ($targetAkun && $targetAkun->id !== $akun->id) {
                    // NIK baru sudah punya akun di master_akun -> naikkan level jadi 2 (Kadus)
                    $dataTarget = [
                        'level' => 2,
                        'email' => $request->email,
                        'no_hp' => $request->no_hp,
                    ];
                    if ($request->filled('password')) {
                        $dataTarget['password'] = Hash::make($request->password);
                    }
                    $targetAkun->update($dataTarget);

                    // Akun kasun lama diturunkan menjadi warga biasa (level 5)
                    $akun->update(['level' => 5]);
                } else {
                    // NIK baru belum punya akun -> update NIK pada akun yang ada
                    $dataAkun = [
                        'nik'   => $nikBaru,
                        'email' => $request->email,
                        'no_hp' => $request->no_hp,
                    ];
                    if ($request->filled('password')) {
                        $dataAkun['password'] = Hash::make($request->password);
                    }
                    $akun->update($dataAkun);
                }

                // Update NIK dan nama_kasun di master_dusun
                master_dusun::where('nik', $nikLama)->update([
                    'nik'        => $nikBaru,
                    'nama_kasun' => $pendudukBaru->nama_lengkap,
                ]);
            } else {
                // NIK tidak berubah, cukup update informasi akun
                $data = [
                    'email' => $request->email,
                    'no_hp' => $request->no_hp,
                ];
                if ($request->filled('password')) {
                    $data['password'] = Hash::make($request->password);
                }
                $akun->update($data);
            }
        });

        return redirect()->route('akunkadus.index')
            ->with('success', 'Akun Kepala Dusun berhasil diperbarui.');
    }

    /**
     * Hapus Akun Kepala Dusun
     */
    public function destroy($id)
{
    $akun = master_akun::where('id', $id)->where('level', 2)->first();

    if (!$akun) {
        return redirect()->route('akunkadus.index')
            ->with('error', 'Akun tidak ditemukan.');
    }

    DB::transaction(function () use ($akun) {
        // hapus data dusun yang terkait NIK akun ini
        master_dusun::where('nik', $akun->nik)->delete();

        // jangan hapus akun, cukup ubah level jadi 5
        $akun->update(['level' => 5]);
    });

    return redirect()->route('akunkadus.index')
        ->with('success', 'Akun Kepala Dusun berhasil dihapus dari daftar dusun.');
}
}

