<?php

namespace App\Services;

use App\Http\Controllers\Admin\GeneratePDFController;
use App\Models\master_pengajuan;
use App\Services\FcmService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SuratApprovalException extends \RuntimeException
{
    /** @var array<int, array{id_pengajuan: int, message: string}> */
    public array $failures = [];

    public static function bulk(array $failures): self
    {
        $e = new self('Batch dibatalkan karena ada surat yang gagal diproses.');
        $e->failures = $failures;

        return $e;
    }
}

/**
 * Satu pintu business logic approval surat untuk Web & Mobile.
 *
 * - Kadus  : Diajukan -> Disetujui Kepala Dusun (+ nomor registrasi unik)
 * - Sekdes : Disetujui Admin -> Disetujui Sekretaris Desa
 * - Kades  : Disetujui Sekretaris Desa -> Selesai (+ nomor final unik + PDF)
 *
 * Setiap approval berjalan dalam transaksi database; nomor dialokasikan
 * (lockForUpdate) di transaksi yang sama sehingga tidak ada nomor ganda
 * maupun nomor yang tertinggal saat gagal. Bulk memakai SATU transaksi
 * (all-or-nothing) dengan penguncian baris terurut per id untuk
 * menghindari deadlock antar request paralel.
 */
class SuratApprovalService
{
    public const STATUS_DIAJUKAN = 'Diajukan';
    public const STATUS_KADUS = 'Disetujui Kepala Dusun';
    public const STATUS_ADMIN = 'Disetujui Admin';
    public const STATUS_SEKDES = 'Disetujui Sekretaris Desa';
    public const STATUS_SELESAI = 'Selesai';

    private const MAX_BULK = 100;
    private const MAX_RETRY_DUPLICATE = 3;

    /* ============================ KADUS ============================ */

    public static function kadusSetuju(int $id, ?string $kadusNik): master_pengajuan
    {
        $result = self::kadusBulkSetuju([$id], $kadusNik);
        if (!empty($result['failed'])) {
            throw new SuratApprovalException($result['failed'][0]['message']);
        }

        return $result['approved'][0]['pengajuan'];
    }

    public static function kadusBulkSetuju(array $ids, ?string $kadusNik): array
    {
        $ids = self::normalizeIds($ids);

        $kadusDusun = SuratNumberService::dusunNameForKadus($kadusNik);
        if (empty($kadusDusun)) {
            throw new SuratApprovalException('Data Kepala Dusun tidak ditemukan.');
        }

        return DB::transaction(function () use ($ids, $kadusNik, $kadusDusun) {
            $approved = [];
            $failed = [];

            $rows = self::lockPengajuanRows($ids);

            foreach ($ids as $id) {
                $pengajuan = $rows[$id] ?? null;
                if (!$pengajuan) {
                    $failed[] = ['id_pengajuan' => $id, 'message' => 'Pengajuan tidak ditemukan.'];
                    continue;
                }

                // Idempoten: sudah disetujui Kadus + bernomor -> anggap sukses.
                if ($pengajuan->status === self::STATUS_KADUS && !empty($pengajuan->no_registrasi)) {
                    $approved[] = ['id_pengajuan' => $id, 'pengajuan' => $pengajuan, 'no_registrasi' => $pengajuan->no_registrasi];
                    continue;
                }

                if ($pengajuan->status !== self::STATUS_DIAJUKAN) {
                    $failed[] = ['id_pengajuan' => $id, 'message' => "Status '{$pengajuan->status}' tidak dapat disetujui Kepala Dusun."];
                    continue;
                }

                // Otorisasi dusun: tolak hanya bila kedua sisi diketahui & berbeda.
                $wargaDusun = SuratNumberService::kkDusunForNik($pengajuan->nik);
                if (!empty($wargaDusun) && !SuratNumberService::dusunMatch($wargaDusun, $kadusDusun)) {
                    $failed[] = ['id_pengajuan' => $id, 'message' => 'Pengajuan bukan dari dusun Anda.'];
                    continue;
                }

                if (empty($pengajuan->no_registrasi)) {
                    $kodeDusun = SuratNumberService::dusunCodeForPengajuan($pengajuan, $kadusNik);
                    $pengajuan->no_registrasi = SuratNumberService::allocateNoRegistrasi($kodeDusun);
                }
                $pengajuan->status = self::STATUS_KADUS;
                $pengajuan->save();

                $approved[] = ['id_pengajuan' => $id, 'pengajuan' => $pengajuan, 'no_registrasi' => $pengajuan->no_registrasi];
            }

            if (!empty($failed)) {
                // All-or-nothing: batalkan seluruh batch bila ada yang gagal.
                throw SuratApprovalException::bulk($failed);
            }

            return ['approved' => $approved, 'failed' => $failed];
        });

        // Trigger Push Notification setelah transaksi database commit
        foreach ($result['approved'] as $item) {
            $pengajuan = $item['pengajuan'];
            $idPengajuan = (string)($pengajuan->id_pengajuan ?? $pengajuan->id);
            FcmService::sendToNik(
                $pengajuan->nik,
                'Status Surat Diperbarui',
                'Surat Anda telah diverifikasi oleh Kepala Dusun dan sedang dalam verifikasi Admin Desa.',
                ['screen' => 'status_detail', 'id_pengajuan' => $idPengajuan]
            );
            FcmService::sendToRole(
                1, // Admin Desa
                'Surat Masuk untuk Admin 📩',
                "Surat warga (NIK: {$pengajuan->nik}) telah diverifikasi Kadus dan siap diproses.",
                ['screen' => 'admin_surat_masuk', 'id_pengajuan' => $idPengajuan]
            );
        }

        return $result;
    }

    /* ============================ SEKDES ============================ */

    public static function sekdesSetuju(int $id): master_pengajuan
    {
        $result = self::sekdesBulkSetuju([$id]);
        if (!empty($result['failed'])) {
            throw new SuratApprovalException($result['failed'][0]['message']);
        }

        return $result['approved'][0]['pengajuan'];
    }

    public static function sekdesBulkSetuju(array $ids): array
    {
        $ids = self::normalizeIds($ids);

        return DB::transaction(function () use ($ids) {
            $approved = [];
            $failed = [];
            $rows = self::lockPengajuanRows($ids);

            foreach ($ids as $id) {
                $pengajuan = $rows[$id] ?? null;
                if (!$pengajuan) {
                    $failed[] = ['id_pengajuan' => $id, 'message' => 'Pengajuan tidak ditemukan.'];
                    continue;
                }
                if ($pengajuan->status === self::STATUS_SEKDES) {
                    $approved[] = ['id_pengajuan' => $id, 'pengajuan' => $pengajuan];
                    continue;
                }
                if ($pengajuan->status !== self::STATUS_ADMIN) {
                    $failed[] = ['id_pengajuan' => $id, 'message' => "Status '{$pengajuan->status}' tidak dapat disetujui Sekretaris Desa."];
                    continue;
                }
                $pengajuan->status = self::STATUS_SEKDES;
                $pengajuan->save();
                $approved[] = ['id_pengajuan' => $id, 'pengajuan' => $pengajuan];
            }

            if (!empty($failed)) {
                throw SuratApprovalException::bulk($failed);
            }

            return ['approved' => $approved, 'failed' => $failed];
        });

        // Trigger Push Notification setelah transaksi database commit
        foreach ($result['approved'] as $item) {
            $pengajuan = $item['pengajuan'];
            $idPengajuan = (string)($pengajuan->id_pengajuan ?? $pengajuan->id);
            FcmService::sendToNik(
                $pengajuan->nik,
                'Status Surat Diperbarui',
                'Surat Anda telah divalidasi Sekretaris Desa dan sedang menunggu persetujuan Kepala Desa.',
                ['screen' => 'status_detail', 'id_pengajuan' => $idPengajuan]
            );
            FcmService::sendToRole(
                4, // Kades
                'Persetujuan TTD Surat 📩',
                "Surat warga (NIK: {$pengajuan->nik}) menunggu persetujuan dan tanda tangan Anda.",
                ['screen' => 'kades_surat_masuk', 'id_pengajuan' => $idPengajuan]
            );
        }

        return $result;
    }

    /* ============================ KADES ============================ */

    public static function kadesSetuju(int $id, bool $withPdf = true): master_pengajuan
    {
        $result = self::kadesBulkSetuju([$id], $withPdf);
        if (!empty($result['failed'])) {
            throw new SuratApprovalException($result['failed'][0]['message']);
        }

        return $result['approved'][0]['pengajuan'];
    }

    public static function kadesBulkSetuju(array $ids, bool $withPdf = true): array
    {
        $ids = self::normalizeIds($ids);

        $result = DB::transaction(function () use ($ids) {
            $approved = [];
            $failed = [];
            $rows = self::lockPengajuanRows($ids);

            foreach ($ids as $id) {
                $pengajuan = $rows[$id] ?? null;
                if (!$pengajuan) {
                    $failed[] = ['id_pengajuan' => $id, 'message' => 'Pengajuan tidak ditemukan.'];
                    continue;
                }
                if ($pengajuan->status === self::STATUS_SELESAI && !empty($pengajuan->nomor_surat_keluar)) {
                    $approved[] = ['id_pengajuan' => $id, 'pengajuan' => $pengajuan, 'nomor_surat_keluar' => $pengajuan->nomor_surat_keluar];
                    continue;
                }
                if ($pengajuan->status !== self::STATUS_SEKDES) {
                    $failed[] = ['id_pengajuan' => $id, 'message' => "Status '{$pengajuan->status}' tidak dapat disahkan Kepala Desa."];
                    continue;
                }
                if (empty($pengajuan->nomor_surat_keluar)) {
                    $pengajuan->nomor_surat_keluar = SuratNumberService::allocateNomorSuratKeluar();
                }
                $pengajuan->status = self::STATUS_SELESAI;
                $pengajuan->save();
                $approved[] = ['id_pengajuan' => $id, 'pengajuan' => $pengajuan, 'nomor_surat_keluar' => $pengajuan->nomor_surat_keluar];
            }

            if (!empty($failed)) {
                throw SuratApprovalException::bulk($failed);
            }

            return ['approved' => $approved, 'failed' => $failed];
        });

        // PDF dibuat SETELAH commit agar lock DB tidak ditahan lama.
        // Best-effort seperti behavior existing (gagal PDF != gagal sah).
        if ($withPdf) {
            foreach ($result['approved'] as &$item) {
                try {
                    (new GeneratePDFController())->generateAndStorePdf($item['id_pengajuan']);
                    $item['pengajuan']->refresh();
                } catch (\Throwable $e) {
                    Log::error('Gagal generate PDF', ['id_pengajuan' => $item['id_pengajuan'], 'error' => $e->getMessage()]);
                }
            }
            unset($item);
        }

        // Trigger Push Notification setelah persetujuan Kades & PDF selesai
        foreach ($result['approved'] as $item) {
            $pengajuan = $item['pengajuan'];
            $idPengajuan = (string)($pengajuan->id_pengajuan ?? $pengajuan->id);
            FcmService::sendToNik(
                $pengajuan->nik,
                'Surat Anda Selesai Diterbitkan! 🎉',
                'Kabar baik! Surat Anda telah selesai ditandatangani Kepala Desa dan siap diunduh secara digital atau diambil di Balai Desa.',
                ['screen' => 'status_selesai', 'id_pengajuan' => $idPengajuan]
            );
        }

        return $result;
    }

    /**
     * Bungkus approval tunggal dengan retry bila menabrak unique index
     * (lapisan pertahanan terakhir; normalnya tidak pernah terjadi
     * karena alokasi sudah serial via lockForUpdate).
     */
    public static function withDuplicateRetry(callable $fn)
    {
        $attempt = 0;
        while (true) {
            try {
                return $fn();
            } catch (QueryException $e) {
                $attempt++;
                if (!SuratNumberService::isDuplicateKey($e) || $attempt >= self::MAX_RETRY_DUPLICATE) {
                    throw $e;
                }
                Log::warning('Retry approval akibat duplikat nomor', ['attempt' => $attempt]);
            }
        }
    }

    /* ============================ helpers ============================ */

    private static function normalizeIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map(
            fn ($v) => is_numeric($v) ? (int) $v : null,
            $ids
        ))));
        sort($ids); // kunci terurut -> cegah deadlock antar request paralel

        if (empty($ids)) {
            throw new SuratApprovalException('Tidak ada surat yang dipilih.');
        }
        if (count($ids) > self::MAX_BULK) {
            throw new SuratApprovalException('Maksimal ' . self::MAX_BULK . ' surat per approval massal.');
        }

        return $ids;
    }

    /**
     * Kunci semua baris pengajuan sekaligus (terurut) dalam transaksi aktif.
     *
     * @return array<int, master_pengajuan>
     */
    private static function lockPengajuanRows(array $ids): array
    {
        $rows = master_pengajuan::whereIn('id_pengajuan', $ids)
            ->orderBy('id_pengajuan')
            ->lockForUpdate()
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->id_pengajuan] = $row;
        }

        return $map;
    }
}
