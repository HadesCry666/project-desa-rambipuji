<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use App\Models\master_akun;

class ResetPasswordControllerMobile extends Controller
{
    /**
     * Verifikasi kode OTP email
     */
    public function verify(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'otp' => 'required|digits:6',
            ], [
                'otp.required' => 'Kode OTP wajib diisi.',
                'otp.digits' => 'Kode OTP harus 6 digit angka.',
            ]);

            $identifier = trim($request->input('email', $request->input('no_hp', '')));

            if (empty($identifier)) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Email wajib diisi.',
                ], 422);
            }

            $resetRecord = DB::table('password_resets')
                ->where('otp', $request->otp)
                ->where('is_used', false)
                ->where(function ($q) use ($identifier) {
                    if (Schema::hasColumn('password_resets', 'email')) {
                        $q->where('email', $identifier);
                    }
                    if (Schema::hasColumn('password_resets', 'no_hp')) {
                        $q->orWhere('no_hp', $identifier);
                    }
                })
                ->latest()
                ->first();

            if (!$resetRecord) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Kode OTP tidak valid atau salah.',
                ], 422);
            }

            if (now()->gt($resetRecord->expired_at)) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Kode OTP telah kedaluwarsa. Silakan minta kode baru.',
                ], 422);
            }

            return response()->json([
                'status' => 200,
                'message' => 'Kode OTP valid.',
            ], 200);

        } catch (ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first();
            return response()->json([
                'status' => 422,
                'message' => $firstError ?? 'Data tidak valid.',
                'errors' => $e->errors(),
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Reset password dengan password baru setelah OTP terverifikasi
     */
    public function reset(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'otp' => 'required|digits:6',
                'password' => [
                    'required',
                    'confirmed',
                    'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/'
                ],
            ], [
                'otp.required' => 'Kode OTP wajib diisi.',
                'password.required' => 'Password baru wajib diisi.',
                'password.confirmed' => 'Konfirmasi password tidak sesuai.',
                'password.regex' => 'Password harus minimal 8 karakter, mengandung huruf besar, huruf kecil, dan angka.',
            ]);

            $identifier = trim($request->input('email', $request->input('no_hp', '')));

            if (empty($identifier)) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Email wajib diisi.',
                ], 422);
            }

            $resetRecord = DB::table('password_resets')
                ->where('otp', $request->otp)
                ->where('is_used', false)
                ->where(function ($q) use ($identifier) {
                    if (Schema::hasColumn('password_resets', 'email')) {
                        $q->where('email', $identifier);
                    }
                    if (Schema::hasColumn('password_resets', 'no_hp')) {
                        $q->orWhere('no_hp', $identifier);
                    }
                })
                ->latest()
                ->first();

            if (!$resetRecord) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Kode OTP tidak valid atau telah digunakan.',
                ], 422);
            }

            if (now()->gt($resetRecord->expired_at)) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Kode OTP telah kedaluwarsa. Silakan minta kode baru.',
                ], 422);
            }

            // Temukan user akun berdasarkan email atau no_hp
            $user = master_akun::where('email', $identifier)
                ->orWhere('no_hp', $identifier)
                ->first();

            if (!$user) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Akun pengguna tidak ditemukan.',
                ], 404);
            }

            $user->password = Hash::make($request->password);
            $user->save();

            // Tandai OTP telah digunakan
            DB::table('password_resets')
                ->where('otp', $request->otp)
                ->where(function ($q) use ($identifier, $user) {
                    if (Schema::hasColumn('password_resets', 'email')) {
                        $q->where('email', $identifier)->orWhere('email', $user->email);
                    }
                    if (Schema::hasColumn('password_resets', 'no_hp')) {
                        $q->orWhere('no_hp', $identifier)->orWhere('no_hp', $user->no_hp);
                    }
                })
                ->update([
                    'is_used' => true,
                    'updated_at' => now(),
                ]);

            return response()->json([
                'status' => 200,
                'message' => 'Password berhasil direset. Silakan login kembali dengan password baru Anda.',
            ], 200);

        } catch (ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first();
            return response()->json([
                'status' => 422,
                'message' => $firstError ?? 'Data tidak valid.',
                'errors' => $e->errors(),
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }
}