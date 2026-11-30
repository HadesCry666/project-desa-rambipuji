<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\master_akun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ForgotPasswordControllerMobile extends Controller
{
    /**
     * Mengirim kode OTP via Email
     */
    public function sendResetOtp(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            // Menerima input 'email' (atau fallback 'no_hp' jika klien mengirimkan no_hp)
            $inputIdentifier = trim($request->input('email', $request->input('no_hp', '')));

            if (empty($inputIdentifier)) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Alamat email wajib diisi.',
                ], 422);
            }

            // Cari akun berdasarkan email (atau no_hp jika dikirim no_hp)
            $akun = master_akun::where('email', $inputIdentifier)
                ->orWhere('no_hp', $inputIdentifier)
                ->first();

            if (!$akun || empty($akun->email)) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Email tidak terdaftar dalam sistem atau akun belum memiliki email.',
                ], 404);
            }

            $targetEmail = trim($akun->email);

            // Validasi format email
            if (!filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Format email akun tidak valid.',
                ], 422);
            }

            // Ambil nama lengkap warga jika tersedia
            $penduduk = DB::table('master_penduduks')->where('nik', $akun->nik)->first();
            $namaLengkap = $penduduk->nama_lengkap ?? 'Warga Desa Rambipuji';

            // Generate OTP 6-digit
            $otp = (string) rand(100000, 999999);
            $expiresAt = now()->addMinutes(10);

            // Simpan / update record OTP ke tabel password_resets
            $dataToStore = [
                'otp' => $otp,
                'expired_at' => $expiresAt,
                'is_used' => false,
                'updated_at' => now(),
                'created_at' => now(),
            ];

            if (Schema::hasColumn('password_resets', 'email')) {
                $dataToStore['email'] = $targetEmail;
            }
            if (Schema::hasColumn('password_resets', 'no_hp')) {
                // Simpan email atau no_hp ke kolom no_hp sebagai kompatibilitas backward
                $dataToStore['no_hp'] = $targetEmail;
            }

            // Hapus atau update token lama untuk email ini
            DB::table('password_resets')->where(function ($q) use ($targetEmail, $akun) {
                if (Schema::hasColumn('password_resets', 'email')) {
                    $q->where('email', $targetEmail);
                }
                if (Schema::hasColumn('password_resets', 'no_hp')) {
                    $q->orWhere('no_hp', $targetEmail)
                      ->orWhere('no_hp', $akun->no_hp);
                }
            })->delete();

            DB::table('password_resets')->insert($dataToStore);

            // Kirim Email OTP menggunakan Mail Laravel
            $appName = config('app.name', 'Desa Rambipuji');
            $fromAddress = config('mail.from.address', 'admin@desarambipuji-jember.com');
            $fromName = config('mail.from.name', $appName);

            Mail::send([], [], function ($message) use ($targetEmail, $otp, $namaLengkap, $appName, $fromAddress, $fromName) {
                $message->from($fromAddress, $fromName)
                    ->to($targetEmail)
                    ->subject('Kode OTP Reset Password - ' . $appName)
                    ->html("
                        <!DOCTYPE html>
                        <html>
                        <head>
                            <meta charset='utf-8'>
                            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                        </head>
                        <body style='margin: 0; padding: 20px; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif;'>
                            <div style='max-width: 560px; margin: 0 auto; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); border: 1px solid #e2e8f0;'>
                                <div style='background-color: #16a34a; padding: 24px; text-align: center;'>
                                    <h2 style='color: #ffffff; margin: 0; font-size: 20px; font-weight: 700;'>Pemerintah Desa Rambipuji</h2>
                                    <p style='color: #dcfce7; margin: 6px 0 0 0; font-size: 13px;'>Layanan Administrasi & Informasi Digital Desa</p>
                                </div>
                                <div style='padding: 32px 24px;'>
                                    <p style='margin: 0 0 16px 0; font-size: 15px; color: #334155;'>Halo <strong>{$namaLengkap}</strong>,</p>
                                    <p style='margin: 0 0 24px 0; font-size: 14px; color: #475569; line-height: 1.6;'>
                                        Kami menerima permintaan reset password untuk akun Aplikasi Desa Anda. Silakan gunakan kode OTP di bawah ini untuk melanjutkan pembuatan password baru:
                                    </p>
                                    <div style='text-align: center; margin: 28px 0;'>
                                        <div style='display: inline-block; background-color: #f0fdf4; border: 2px dashed #16a34a; border-radius: 12px; padding: 14px 28px;'>
                                            <span style='font-size: 32px; font-weight: 800; letter-spacing: 6px; color: #16a34a; font-family: monospace;'>{$otp}</span>
                                        </div>
                                    </div>
                                    <p style='margin: 0 0 16px 0; font-size: 13px; color: #dc2626; text-align: center;'>
                                        *Kode ini berlaku selama <strong>10 menit</strong>.
                                    </p>
                                    <div style='background-color: #f8fafc; border-left: 4px solid #16a34a; padding: 12px 16px; border-radius: 4px; margin-top: 24px;'>
                                        <p style='margin: 0; font-size: 12px; color: #64748b; line-height: 1.5;'>
                                            Demi keamanan akun Anda, <strong>JANGAN berikan kode OTP ini kepada siapa pun</strong> termasuk perangkat desa atau petugas teknis.
                                        </p>
                                    </div>
                                </div>
                                <div style='background-color: #f8fafc; padding: 16px 24px; text-align: center; border-top: 1px solid #e2e8f0;'>
                                    <p style='margin: 0; font-size: 11px; color: #94a3b8;'>Jika Anda tidak merasa meminta reset password, silakan abaikan email ini.</p>
                                    <p style='margin: 6px 0 0 0; font-size: 11px; color: #94a3b8;'>&copy; " . date('Y') . " Pemerintah Desa Rambipuji, Kabupaten Jember.</p>
                                </div>
                            </div>
                        </body>
                        </html>
                    ");
            });

            return response()->json([
                'status' => 200,
                'message' => 'Kode OTP berhasil dikirim ke email ' . $targetEmail . '. Silakan periksa kotak masuk atau folder spam Anda.',
                'email' => $targetEmail,
            ], 200);

        } catch (ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first();
            return response()->json([
                'status' => 422,
                'message' => $firstError ?? 'Email tidak valid.',
                'errors' => $e->errors(),
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Gagal mengirim email OTP: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Alias method untuk kompatibilitas route sendResetOtpWhatsApp
     */
    public function sendResetOtpWhatsApp(Request $request): \Illuminate\Http\JsonResponse
    {
        return $this->sendResetOtp($request);
    }
}