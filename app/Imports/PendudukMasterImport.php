<?php

namespace App\Imports;

use App\Models\master_kartukeluarga;
use App\Models\master_penduduk;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Import Master Penduduk dengan struktur kolom sesuai tabel master_penduduks.
 *
 * Header yang diharapkan (heading row, snake_case):
 * nik, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, agama,
 * pendidikan, pekerjaan, golongan_darah, status_perkawinan, status_keluarga,
 * kewarganegaraan, no_kk, no_kitap, no_paspor, nama_ayah, nama_ibu, tanggal_perkawinan
 */
class PendudukMasterImport implements ToCollection, WithHeadingRow
{
    protected int $inserted = 0;
    protected array $skipped = [];
    protected array $errors = [];

    public function getInserted(): int
    {
        return $this->inserted;
    }

    public function getSkipped(): array
    {
        return $this->skipped;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function collection(Collection $rows)
    {
        $seenInFile = [];
        $existingColumns = array_flip(Schema::getColumnListing('master_penduduks'));

        foreach ($rows as $index => $row) {
            $baris = $index + 2; // baris 1 = header

            $nik = preg_replace('/\D/', '', trim((string) ($row['nik'] ?? '')));
            $nama = trim((string) ($row['nama_lengkap'] ?? ''));
            $noKk = preg_replace('/\D/', '', trim((string) ($row['no_kk'] ?? '')));

            // ---- Validasi wajib ----
            if ($nik === '' || strlen($nik) !== 16) {
                $this->errors[] = "Baris {$baris}: NIK wajib 16 digit angka.";
                continue;
            }
            if ($nama === '') {
                $this->errors[] = "Baris {$baris}: nama_lengkap wajib diisi.";
                continue;
            }
            if ($noKk === '' || strlen($noKk) !== 16) {
                $this->errors[] = "Baris {$baris}: no_kk wajib 16 digit angka.";
                continue;
            }

            // ---- Duplikat dalam file ----
            if (isset($seenInFile[$nik])) {
                $this->skipped[] = "Baris {$baris}: NIK {$nik} duplikat dalam file (dilewati).";
                continue;
            }
            $seenInFile[$nik] = true;

            // ---- Duplikat di database (primary key) ----
            if (master_penduduk::where('nik', $nik)->exists()) {
                $this->skipped[] = "Baris {$baris}: NIK {$nik} sudah terdaftar (dilewati).";
                continue;
            }

            // ---- Relasi KK harus ada ----
            if (!master_kartukeluarga::where('no_kk', $noKk)->exists()) {
                $this->errors[] = "Baris {$baris}: no_kk {$noKk} tidak ditemukan di data Kartu Keluarga.";
                continue;
            }

            // ---- Tanggal ----
            try {
                $tanggalLahir = $this->parseDate($row['tanggal_lahir'] ?? null);
            } catch (\Exception $e) {
                $this->errors[] = "Baris {$baris}: format tanggal_lahir tidak valid (gunakan YYYY-MM-DD atau DD/MM/YYYY).";
                continue;
            }

            try {
                $tanggalKawin = $this->parseDate($row['tanggal_perkawinan'] ?? null, true);
            } catch (\Exception $e) {
                $this->errors[] = "Baris {$baris}: format tanggal_perkawinan tidak valid (gunakan YYYY-MM-DD atau DD/MM/YYYY).";
                continue;
            }

            $data = [
                'nik' => $nik,
                'nama_lengkap' => substr($nama, 0, 50),
                'jenis_kelamin' => $this->limit($row['jenis_kelamin'] ?? null, 15),
                'tempat_lahir' => $this->limit($row['tempat_lahir'] ?? null, 30),
                'tanggal_lahir' => $tanggalLahir,
                'agama' => $this->limit($row['agama'] ?? null, 20),
                'pendidikan' => $this->limit($row['pendidikan'] ?? null, 50),
                'pekerjaan' => $this->limit($row['pekerjaan'] ?? null, 50),
                'golongan_darah' => $this->limit($row['golongan_darah'] ?? null, 3),
                'status_perkawinan' => $this->limit($row['status_perkawinan'] ?? null, 20),
                'status_keluarga' => $this->limit($row['status_keluarga'] ?? null, 20),
                'kewarganegaraan' => $this->limit($row['kewarganegaraan'] ?? null, 5),
                'no_kitap' => $this->limit($row['no_kitap'] ?? null, 255),
                'no_paspor' => $this->limit($row['no_paspor'] ?? null, 255),
                'no_kk' => $noKk,
                'nama_ayah' => $this->emptyToNull($row['nama_ayah'] ?? null),
                'nama_ibu' => $this->emptyToNull($row['nama_ibu'] ?? null),
                'tanggal_perkawinan' => $tanggalKawin,
            ];

            // Filter data ke kolom yang benar-benar ada di tabel master_penduduks (mencegah Unknown column error)
            $data = array_intersect_key($data, $existingColumns);

            try {
                master_penduduk::create($data);
                $this->inserted++;
            } catch (\Exception $e) {
                $this->errors[] = "Baris {$baris}: gagal disimpan ({$nik}).";
            }
        }
    }

    protected function limit($value, int $max): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);
        if ($value === '' || $value === '-') {
            return null;
        }

        return substr($value, 0, $max);
    }

    protected function emptyToNull($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);
        if ($value === '' || $value === '-') {
            return null;
        }

        return $value;
    }

    protected function parseDate($value, bool $nullable = false): ?string
    {
        if ($value === null || trim((string) $value) === '' || trim((string) $value) === '-') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }

        if (is_numeric($value)) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d');
        }

        $text = trim((string) $value);

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd|m|Y', 'Y/m/d'] as $format) {
            try {
                return Carbon::createFromFormat($format, str_replace('|', '/', $text))->format('Y-m-d');
            } catch (\Exception $e) {
                continue;
            }
        }

        try {
            return Carbon::parse($text)->format('Y-m-d');
        } catch (\Exception $e) {
            throw new \Exception('Invalid date: ' . $text);
        }
    }
}
