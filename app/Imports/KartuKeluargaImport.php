<?php

namespace App\Imports;

use App\Models\master_kartukeluarga;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Import Master Kartu Keluarga dengan struktur kolom sesuai tabel master_kartukeluargas.
 *
 * Header yang diharapkan (heading row, snake_case):
 * no_kk, alamat, rt, rw, dusun, desa, kecamatan, kode_pos, kabupaten, provinsi
 */
class KartuKeluargaImport implements ToCollection, WithHeadingRow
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
        $existingColumns = array_flip(Schema::getColumnListing('master_kartukeluargas'));

        foreach ($rows as $index => $row) {
            $baris = $index + 2; // baris 1 = header

            $noKk = preg_replace('/\D/', '', trim((string) ($row['no_kk'] ?? '')));
            $alamat = trim((string) ($row['alamat'] ?? ''));
            $rt = trim((string) ($row['rt'] ?? ''));
            $rw = trim((string) ($row['rw'] ?? ''));
            $dusun = trim((string) ($row['dusun'] ?? ''));

            // ---- Validasi wajib ----
            if ($noKk === '' || strlen($noKk) !== 16) {
                $this->errors[] = "Baris {$baris}: no_kk wajib 16 digit angka.";
                continue;
            }
            if ($alamat === '') {
                $this->errors[] = "Baris {$baris}: alamat wajib diisi.";
                continue;
            }
            if ($rt === '' || $rw === '') {
                $this->errors[] = "Baris {$baris}: rt dan rw wajib diisi.";
                continue;
            }
            if ($dusun === '') {
                $this->errors[] = "Baris {$baris}: dusun wajib diisi.";
                continue;
            }

            // ---- Duplikat dalam file ----
            if (isset($seenInFile[$noKk])) {
                $this->skipped[] = "Baris {$baris}: No. KK {$noKk} duplikat dalam file (dilewati).";
                continue;
            }
            $seenInFile[$noKk] = true;

            // ---- Duplikat di database (primary key) ----
            if (master_kartukeluarga::where('no_kk', $noKk)->exists()) {
                $this->skipped[] = "Baris {$baris}: No. KK {$noKk} sudah terdaftar (dilewati).";
                continue;
            }

            $data = [
                'no_kk' => $noKk,
                'alamat' => substr($alamat, 0, 255),
                'rt' => substr($rt, 0, 3),
                'rw' => substr($rw, 0, 3),
                'dusun' => substr($dusun, 0, 50),
                'desa' => $this->default($row['desa'] ?? null, 'Rambipuji', 30),
                'kecamatan' => $this->default($row['kecamatan'] ?? null, 'Rambipuji', 50),
                'kode_pos' => $this->kodePos($row['kode_pos'] ?? null),
                'kabupaten' => $this->default($row['kabupaten'] ?? null, 'Jember', 30),
                'provinsi' => $this->default($row['provinsi'] ?? null, 'Jawa Timur', 30),
            ];

            // Filter data ke kolom yang benar-benar ada di tabel master_kartukeluargas
            $data = array_intersect_key($data, $existingColumns);

            try {
                master_kartukeluarga::create($data);
                $this->inserted++;
            } catch (\Exception $e) {
                $this->errors[] = "Baris {$baris}: gagal disimpan ({$noKk}).";
            }
        }
    }

    protected function default($value, string $fallback, int $max): string
    {
        if ($value === null) {
            return $fallback;
        }
        $value = trim((string) $value);
        if ($value === '' || $value === '-') {
            return $fallback;
        }

        return substr($value, 0, $max);
    }

    protected function kodePos($value): int
    {
        $digits = preg_replace('/\D/', '', (string) ($value ?? ''));
        if ($digits === '') {
            return 68152;
        }

        return (int) $digits;
    }
}
