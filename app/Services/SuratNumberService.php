<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu-satunya sumber logika generator nomor surat untuk Web & Mobile.
 *
 * Format dipertahankan persis seperti existing:
 * - Nomor registrasi (Kadus) : 407/{urut 3 digit}/2006.{kodeDusun 2 digit}/{bulan Romawi}/{tahun}
 *                              contoh: 407/002/2006.03/IX/2026
 * - Nomor final (Kades)      : 511/{urut 3 digit}/35.09.13.2006/{tahun}
 *                              contoh: 511/001/35.09.13.2006/2026
 *
 * Concurrency-safe: alokasi nomor memakai transaksi database +
 * row locking (lockForUpdate) pada tabel surat_counters (sequence per
 * periode). Counter diinisialisasi dari nilai MAX existing sehingga
 * kompatibel dengan data yang sudah berjalan. TIDAK memakai
 * count()+1 / max()+1 tanpa lock untuk penentuan nomor final.
 */
class SuratNumberService
{
    public const KODE_REG_AWAL = '407';
    public const KODE_FINAL_AWAL = '511';
    public const KODE_DESA = '35.09.13.2006';
    public const PREFIX_DUSUN = '2006.';

    // SQL untuk mengambil angka urut dari posisi kedua nomor registrasi.
    private const SQL_REG_SEQ = "CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(no_registrasi, '/', 2), '/', -1) AS UNSIGNED)";

    // SQL untuk mengambil angka urut dari posisi kedua nomor final.
    private const SQL_FINAL_SEQ = "CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(nomor_surat_keluar, '/', 2), '/', -1) AS UNSIGNED)";

    /* ============================================================
     * Format helpers
     * ============================================================ */

    public static function romanMonth(int $month): string
    {
        return [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ][$month] ?? 'I';
    }

    public static function formatRegistrasi(int $urut, ?string $kodeDusun, ?Carbon $date = null): string
    {
        $date = $date ? $date->copy() : Carbon::now();
        $kodeDusun = $kodeDusun !== null && $kodeDusun !== ''
            ? str_pad((string) $kodeDusun, 2, '0', STR_PAD_LEFT)
            : '--';

        return sprintf(
            '%s/%s/%s%s/%s/%s',
            self::KODE_REG_AWAL,
            str_pad((string) $urut, 3, '0', STR_PAD_LEFT),
            self::PREFIX_DUSUN,
            $kodeDusun,
            self::romanMonth((int) $date->month),
            $date->year
        );
    }

    public static function formatFinal(int $urut, ?Carbon $date = null): string
    {
        $date = $date ? $date->copy() : Carbon::now();

        return sprintf(
            '%s/%s/%s/%s',
            self::KODE_FINAL_AWAL,
            str_pad((string) $urut, 3, '0', STR_PAD_LEFT),
            self::KODE_DESA,
            $date->year
        );
    }

    /* ============================================================
     * Dusun helpers (pemetaan kode dusun resmi Desa Rambipuji)
     * ============================================================ */

    /**
     * Ketentuan resmi pemetaan kode dusun Desa Rambipuji:
     * 01 = Dusun Kaliputih
     * 02 = Dusun Curah Ancar
     * 03 = Dusun Kidul Pasar
     * 04 = Dusun Krajan
     * 05 = Dusun Gudang Rejo
     * 06 = Dusun Gudang Karang
     */
    public const KODE_DUSUN_RESMI = [
        'kaliputih'     => '01',
        'curah ancar'   => '02',
        'curahancar'    => '02',
        'kidul pasar'   => '03',
        'kidulpasar'    => '03',
        'krajan'        => '04',
        'gudang rejo'   => '05',
        'gudangrejo'    => '05',
        'gudang karang' => '06',
        'gudangkarang'  => '06',
    ];

    /**
     * Dapatkan kode dusun 2 digit berdasarkan nama dusun (misal: 'Dusun Kaliputih' -> '01')
     */
    public static function getKodeDusunByName(?string $namaDusun): ?string
    {
        if (empty($namaDusun)) {
            return null;
        }

        $clean = self::normalizeDusun($namaDusun);

        foreach (self::KODE_DUSUN_RESMI as $key => $code) {
            if ($clean === $key || str_contains($clean, $key) || str_contains($key, $clean)) {
                return $code;
            }
        }

        return null;
    }

    public static function normalizeDusun(?string $value): string
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/^dusun\s+/i', '', $value);
        $value = trim(preg_replace('/\s+/', ' ', (string) $value));

        return $value;
    }

    /**
     * Samakan semantik filter dusun yang dipakai controller existing:
     * cocok bila sama persis (case-insensitive) atau saling mengandung.
     */
    public static function dusunMatch(?string $a, ?string $b): bool
    {
        $na = self::normalizeDusun($a);
        $nb = self::normalizeDusun($b);
        if ($na === '' || $nb === '') {
            return false;
        }
        if ($na === $nb) {
            return true;
        }

        return str_contains($na, $nb) || str_contains($nb, $na);
    }

    /** Baris master_dusun milik NIK Kadus (relasi existing: master_dusun.nik). */
    public static function kadusDusunRow(?string $nikKadus): ?object
    {
        if (empty($nikKadus)) {
            return null;
        }

        return DB::table('master_dusun')->where('nik', $nikKadus)->first();
    }

    public static function dusunCodeForKadus(?string $nikKadus): ?string
    {
        $row = self::kadusDusunRow($nikKadus);
        if (!$row) {
            return null;
        }

        if (!empty($row->nama_dusun)) {
            $code = self::getKodeDusunByName($row->nama_dusun);
            if ($code !== null) {
                return $code;
            }
        }

        return str_pad((string) $row->id_dusun, 2, '0', STR_PAD_LEFT);
    }

    public static function dusunNameForKadus(?string $nikKadus): ?string
    {
        $row = self::kadusDusunRow($nikKadus);

        return $row ? trim((string) $row->nama_dusun) : null;
    }

    /** Nama dusun warga dari KK (master_kartukeluargas.dusun via no_kk). */
    public static function kkDusunForNik(?string $nik): ?string
    {
        if (empty($nik)) {
            return null;
        }
        $penduduk = DB::table('master_penduduks')->where('nik', $nik)->first();
        if (!$penduduk || empty($penduduk->no_kk)) {
            return null;
        }
        $kk = DB::table('master_kartukeluargas')->where('no_kk', $penduduk->no_kk)->first();

        return ($kk && !empty($kk->dusun)) ? trim((string) $kk->dusun) : null;
    }

    /**
     * Kode dusun 2 digit untuk NIK warga pengaju:
     * 1. Cek langsung via nama dusun di KK pemohon ke pemetaan kode resmi (01..06)
     * 2. Fallback cek ke tabel master_dusun
     */
    public static function dusunCodeForWargaNik(?string $nik): ?string
    {
        $dusunKK = self::kkDusunForNik($nik);
        if (empty($dusunKK)) {
            return null;
        }

        // 1. Cek langsung via mapping resmi (01..06)
        $code = self::getKodeDusunByName($dusunKK);
        if ($code !== null) {
            return $code;
        }

        // 2. Fallback cek ke tabel master_dusun
        $row = DB::table('master_dusun')->whereRaw('LOWER(TRIM(nama_dusun)) = ?', [self::normalizeDusun($dusunKK)])->first();
        if (!$row) {
            $row = DB::table('master_dusun')->where('nama_dusun', 'LIKE', '%' . trim($dusunKK) . '%')->first();
        }
        if (!$row) {
            $clean = trim(preg_replace('/^dusun\s+/i', '', trim($dusunKK)));
            if ($clean !== '' && $clean !== trim($dusunKK)) {
                $row = DB::table('master_dusun')->where('nama_dusun', 'LIKE', '%' . $clean . '%')->first();
            }
        }

        if ($row) {
            $codeFromRow = self::getKodeDusunByName($row->nama_dusun);
            if ($codeFromRow !== null) {
                return $codeFromRow;
            }
            return str_pad((string) $row->id_dusun, 2, '0', STR_PAD_LEFT);
        }

        return null;
    }

    /**
     * Kode dusun untuk nomor registrasi sebuah pengajuan:
     * 1) Dari dusun pemohon (via KK warga pemohon atau field dusun di pengajuan)
     * 2) Fallback ke dusun Kadus approver
     * 3) Fallback '--'
     */
    public static function dusunCodeForPengajuan(object $pengajuan, ?string $kadusNik = null): string
    {
        // 1. Cek langsung dari atribut dusun pemohon pada objek pengajuan (jika tersedia)
        if (!empty($pengajuan->dusun)) {
            $code = self::getKodeDusunByName($pengajuan->dusun);
            if ($code !== null) {
                return $code;
            }
        }
        if (!empty($pengajuan->nama_dusun)) {
            $code = self::getKodeDusunByName($pengajuan->nama_dusun);
            if ($code !== null) {
                return $code;
            }
        }

        // 2. Cek dari NIK pemohon via data KK
        $code = self::dusunCodeForWargaNik($pengajuan->nik ?? null);
        if ($code !== null) {
            return $code;
        }

        // 3. Fallback ke dusun Kadus approver
        $code = self::dusunCodeForKadus($kadusNik);
        if ($code !== null) {
            return $code;
        }

        // 4. Pertahankan segmen dusun yang sudah ada bila masih valid
        if (!empty($pengajuan->no_registrasi) && preg_match('/^407\/\d+\/2006\.([A-Za-z0-9-]{2})\//', (string) $pengajuan->no_registrasi, $m)) {
            return $m[1];
        }

        return '--';
    }

    private static ?bool $hasCounterTable = null;

    /**
     * Cek keberadaan tabel surat_counters secara aman tanpa query DDL
     * dan di-cache dalam static memory request saat ini.
     */
    public static function hasCounterTable(): bool
    {
        if (self::$hasCounterTable !== null) {
            return self::$hasCounterTable;
        }

        try {
            self::$hasCounterTable = Schema::hasTable('surat_counters');
        } catch (\Throwable $e) {
            self::$hasCounterTable = false;
        }

        return self::$hasCounterTable;
    }

    /* ============================================================
     * Nilai MAX existing (dipakai untuk preview & inisialisasi counter)
     * ============================================================ */

    public static function maxRegistrasi(int $year, int $month): int
    {
        $bulanRomawi = self::romanMonth($month);

        return (int) (DB::table('master_pengajuan')
            ->whereNotNull('no_registrasi')
            ->where('no_registrasi', 'LIKE', self::KODE_REG_AWAL . '/%')
            ->where(function ($q) use ($year, $month, $bulanRomawi) {
                $q->where(function ($sub) use ($year, $month) {
                    $sub->whereYear('created_at', $year)
                        ->whereMonth('created_at', $month);
                })
                ->orWhere('no_registrasi', 'LIKE', "%/{$bulanRomawi}/{$year}");
            })
            ->selectRaw('MAX(' . self::SQL_REG_SEQ . ') as nomor')
            ->value('nomor') ?? 0);
    }

    public static function maxFinal(int $year): int
    {
        return (int) (DB::table('master_pengajuan')
            ->whereNotNull('nomor_surat_keluar')
            ->where(function ($q) use ($year) {
                $q->where('nomor_surat_keluar', 'LIKE', self::KODE_FINAL_AWAL . '/%/' . self::KODE_DESA . '/' . $year)
                  ->orWhere('nomor_surat_keluar', 'LIKE', self::KODE_FINAL_AWAL . '/%/' . $year);
            })
            ->selectRaw('MAX(' . self::SQL_FINAL_SEQ . ') as nomor')
            ->value('nomor') ?? 0);
    }

    /* ============================================================
     * Preview (tampilan saja, TIDAK mengalokasikan nomor)
     * ============================================================ */

    public static function peekNoRegistrasi(?string $kodeDusun, ?Carbon $date = null): string
    {
        $date = $date ? $date->copy() : Carbon::now();
        $key = self::counterKeyReg($date);
        $counter = null;
        if (self::hasCounterTable()) {
            try {
                $counter = DB::table('surat_counters')->where('counter_key', $key)->first();
            } catch (\Throwable $e) {
                $counter = null;
            }
        }
        $dbMax = self::maxRegistrasi((int) $date->year, (int) $date->month);
        $next = max($counter ? ((int) $counter->last_number) : 0, $dbMax) + 1;

        return self::formatRegistrasi($next, $kodeDusun, $date);
    }

    public static function peekNomorSuratKeluar(?Carbon $date = null): string
    {
        $date = $date ? $date->copy() : Carbon::now();
        $key = self::counterKeyFinal($date);
        $counter = null;
        if (self::hasCounterTable()) {
            try {
                $counter = DB::table('surat_counters')->where('counter_key', $key)->first();
            } catch (\Throwable $e) {
                $counter = null;
            }
        }
        $dbMax = self::maxFinal((int) $date->year);
        $next = max($counter ? ((int) $counter->last_number) : 0, $dbMax) + 1;

        return self::formatFinal($next, $date);
    }

    /* ============================================================
     * Alokasi atomic (dipakai saat approval/simpan, di dalam transaksi)
     * ============================================================ */

    public static function counterKeyReg(Carbon $date): string
    {
        return sprintf('reg:%04d-%02d', $date->year, $date->month);
    }

    public static function counterKeyFinal(Carbon $date): string
    {
        return sprintf('final:%04d', $date->year);
    }

    /**
     * Ambil angka urut berikutnya.
     * Jika tabel surat_counters ada: gunakan row-level locking.
     * Jika belum ada / di shared hosting: fallback aman langsung dari master_pengajuan.
     */
    private static function nextSequence(string $key, callable $initMax): int
    {
        $dbMax = max(0, (int) $initMax());

        // Jika tabel surat_counters tidak ada di database, gunakan data max dari master_pengajuan
        if (!self::hasCounterTable()) {
            return $dbMax + 1;
        }

        try {
            $row = DB::table('surat_counters')->where('counter_key', $key)->lockForUpdate()->first();

            if (!$row) {
                try {
                    DB::table('surat_counters')->insert([
                        'counter_key' => $key,
                        'last_number' => $dbMax,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                } catch (\Throwable $e) {
                    // Transaksi lain mungkin sudah meng-insert
                }
                $row = DB::table('surat_counters')->where('counter_key', $key)->lockForUpdate()->first();
            }

            $currentMax = max((int) ($row ? $row->last_number : 0), $dbMax);
            $next = $currentMax + 1;

            if ($row) {
                DB::table('surat_counters')->where('counter_key', $key)->update([
                    'last_number' => $next,
                    'updated_at'  => now(),
                ]);
            }

            return $next;
        } catch (\Throwable $e) {
            return $dbMax + 1;
        }
    }

    public static function allocateNoRegistrasi(?string $kodeDusun, ?Carbon $date = null): string
    {
        $date = $date ? $date->copy() : Carbon::now();
        $key = self::counterKeyReg($date);

        return DB::transaction(function () use ($key, $kodeDusun, $date) {
            $next = self::nextSequence(
                $key,
                fn () => self::maxRegistrasi((int) $date->year, (int) $date->month)
            );

            $formatted = self::formatRegistrasi($next, $kodeDusun, $date);

            // Double protection: pastikan nomor registrasi benar-benar belum pernah terpakai
            while (DB::table('master_pengajuan')->where('no_registrasi', $formatted)->lockForUpdate()->exists()) {
                $next++;
                $formatted = self::formatRegistrasi($next, $kodeDusun, $date);
                if (self::hasCounterTable()) {
                    try {
                        DB::table('surat_counters')->where('counter_key', $key)->update([
                            'last_number' => $next,
                            'updated_at'  => now(),
                        ]);
                    } catch (\Throwable $e) {
                        // ignore
                    }
                }
            }

            return $formatted;
        });
    }

    public static function allocateNomorSuratKeluar(?Carbon $date = null): string
    {
        $date = $date ? $date->copy() : Carbon::now();
        $key = self::counterKeyFinal($date);

        return DB::transaction(function () use ($key, $date) {
            $next = self::nextSequence(
                $key,
                fn () => self::maxFinal((int) $date->year)
            );

            $formatted = self::formatFinal($next, $date);

            // Double protection: pastikan nomor surat keluar benar-benar belum pernah terpakai
            while (DB::table('master_pengajuan')->where('nomor_surat_keluar', $formatted)->lockForUpdate()->exists()) {
                $next++;
                $formatted = self::formatFinal($next, $date);
                if (self::hasCounterTable()) {
                    try {
                        DB::table('surat_counters')->where('counter_key', $key)->update([
                            'last_number' => $next,
                            'updated_at'  => now(),
                        ]);
                    } catch (\Throwable $e) {
                        // ignore
                    }
                }
            }

            return $formatted;
        });
    }

    public static function isDuplicateKey(\Throwable $e): bool
    {
        $prev = $e instanceof QueryException ? $e->getPrevious() : $e;
        while ($prev) {
            $code = (string) ($prev->getCode() ?? '');
            $msg = (string) ($prev->getMessage() ?? '');
            if ($code === '1062' || str_contains($msg, '1062') || str_contains($msg, 'Duplicate entry')) {
                return true;
            }
            $prev = method_exists($prev, 'getPrevious') ? $prev->getPrevious() : null;
            if ($prev === $e) {
                break;
            }
        }

        return false;
    }
}
