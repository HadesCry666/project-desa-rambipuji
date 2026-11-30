<?php

namespace App\Services;

use App\Models\master_akun;
use App\Models\notifikasi_pengajuan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class FcmService
{
    /**
     * Dapatkan OAuth2 Access Token dari Google Service Account
     * Menggunakan OpenSSL bawaan PHP (tanpa perlu composer package tambahan).
     */
    public static function getAccessToken(): ?string
    {
        return Cache::remember('fcm_v1_access_token', 3300, function () {
            $credPath = storage_path('app/firebase-credentials.json');
            if (!file_exists($credPath)) {
                Log::error('FcmService: firebase-credentials.json tidak ditemukan di storage/app/');
                return null;
            }

            $creds = json_decode(file_get_contents($credPath), true);
            if (!$creds || !isset($creds['client_email']) || !isset($creds['private_key'])) {
                Log::error('FcmService: Format firebase-credentials.json tidak valid');
                return null;
            }

            $b64Url = function ($data) {
                return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
            };

            $header = $b64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $now = time();
            $claims = $b64Url(json_encode([
                'iss'   => $creds['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud'   => 'https://oauth2.googleapis.com/token',
                'iat'   => $now,
                'exp'   => $now + 3600,
            ]));

            $unsigned = $header . '.' . $claims;
            $signature = '';
            if (!openssl_sign($unsigned, $signature, $creds['private_key'], OPENSSL_ALGO_SHA256)) {
                Log::error('FcmService: Gagal menandatangani JWT dengan OpenSSL');
                return null;
            }

            $jwt = $unsigned . '.' . $b64Url($signature);

            $ch = curl_init('https://oauth2.googleapis.com/token');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $response = curl_exec($ch);
            curl_close($ch);

            $data = json_decode($response, true);
            return $data['access_token'] ?? null;
        });
    }

    /**
     * Kirim Push Notification ke satu FCM Token
     */
    public static function sendToToken(?string $fcmToken, string $title, string $body, array $data = []): bool
    {
        if (empty($fcmToken)) {
            return false;
        }

        $accessToken = self::getAccessToken();
        if (!$accessToken) {
            Log::error('FcmService: Gagal mendapatkan access token');
            return false;
        }

        $credPath = storage_path('app/firebase-credentials.json');
        $creds = json_decode(file_get_contents($credPath), true);
        $projectId = $creds['project_id'] ?? 'desa-rambipuji';

        // Format data values harus selalu string
        $stringData = [];
        foreach ($data as $k => $v) {
            $stringData[(string)$k] = (string)$v;
        }

        $payload = [
            'message' => [
                'token' => $fcmToken,
                'notification' => [
                    'title' => $title,
                    'body'  => $body,
                ],
                'data' => $stringData,
                'android' => [
                    'priority' => 'HIGH',
                    'notification' => [
                        'channel_id' => 'desa_channel',
                        'sound'      => 'default',
                    ],
                ],
            ],
        ];

        $ch = curl_init("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json; UTF-8',
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            return true;
        }

        Log::warning("FcmService: Gagal mengirim notifikasi (HTTP {$httpCode}): {$result}");
        return false;
    }

    /**
     * Kirim notifikasi ke NIK tertentu + simpan ke tabel notifikasi_pengajuan
     */
    public static function sendToNik(string $nik, string $title, string $body, array $data = []): bool
    {
        // 1. Simpan ke database notifikasi agar muncul di NotificationScreen
        try {
            notifikasi_pengajuan::create([
                'nik'     => $nik,
                'jenis'   => $data['jenis'] ?? 'pengajuan',
                'id_ref'  => $data['id_pengajuan'] ?? null,
                'pesan'   => $body,
            ]);
        } catch (\Throwable $e) {
            Log::warning('FcmService: Gagal menyimpan log notifikasi_pengajuan: ' . $e->getMessage());
        }

        // 2. Kirim Push Notification ke HP
        $user = master_akun::where('nik', $nik)->first();
        if ($user && !empty($user->fcm_token)) {
            return self::sendToToken($user->fcm_token, $title, $body, $data);
        }

        return false;
    }

    /**
     * Kirim notifikasi ke role tertentu (level):
     * Level 2 = Kadus, Level 3 = Sekdes, Level 4 = Kades
     */
    public static function sendToRole(int $level, string $title, string $body, array $data = []): int
    {
        $users = master_akun::where('level', $level)->whereNotNull('fcm_token')->get();
        $successCount = 0;

        foreach ($users as $user) {
            if (self::sendToToken($user->fcm_token, $title, $body, $data)) {
                $successCount++;
            }
        }

        return $successCount;
    }
}

