<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use App\Models\master_kartukeluarga;
use App\Models\master_penduduk;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Illuminate\Support\Facades\DB;
use Exception;

class PendudukImport implements ToCollection, WithHeadingRow
{
    protected $errors = [];

    public function getErrors()
    {
        return $this->errors;
    }

    protected function digits($value): string
    {
        $value = trim((string) $value);
        if (preg_match('/^\d+\.0+$/', $value)) {
            $value = substr($value, 0, strpos($value, '.'));
        }

        return preg_replace('/\D/', '', $value);
    }

    protected function parseTanggalLahir($value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_numeric($value) && (float) $value > 0) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        $value = trim((string) $value);
        if (!preg_match('/^(\\d{1,2})[|\\/](\\d{1,2})[|\\/](\\d{4})$/', $value, $parts)) {
            return null;
        }

        $day = (int) $parts[1];
        $month = (int) $parts[2];
        $year = (int) $parts[3];
        if (!checkdate($month, $day, $year)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    public function collection(Collection $rows)
    {
        DB::transaction(function () use ($rows) {

            foreach ($rows as $index => $row) {

                $baris = $index + 2; // Baris 1 adalah header Excel
                $errorCountBeforeRow = count($this->errors);

                // =================== VALIDASI NOMOR KK ===================

                $row = $row->toArray();
                if (count($row) !== 12) {
                    $this->errors[] = "Baris {$baris}: Template harus berisi tepat 12 kolom sesuai format import KK.";
                    continue;
                }
                $values = array_values($row);
                $noKK = $this->digits($values[2] ?? $row['nomor_kk'] ?? '');
                $row['kecamatan'] = $values[0] ?? $row['kecamatan'] ?? '';
                $row['kelurahan'] = $values[1] ?? $row['kelurahan'] ?? '';
                $row['nomor_kk'] = $noKK;
                $row['nomor_ktp'] = $values[3] ?? $row['nomor_ktp'] ?? '';
                $row['nama'] = $values[4] ?? $row['nama'] ?? '';
                $row['tempat_lahir'] = $values[5] ?? $row['tempat_lahir'] ?? '';
                $row['tanggal_lahir'] = $values[6] ?? $row['tanggal_lahir'] ?? '';
                $row['sts_kawin'] = $values[7] ?? $row['sts_kawin'] ?? '';
                $row['kelamin'] = $values[8] ?? $row['kelamin'] ?? '';
                $row['alamat'] = $values[9] ?? $row['alamat'] ?? '';
                $row['rt'] = $values[10] ?? $row['rt'] ?? '';
                $row['rw'] = $values[11] ?? $row['rw'] ?? '';

                if (empty($noKK)) {
                    $this->errors[] = "Baris {$baris}: Nomor KK kosong.";
                } elseif (strlen($noKK) !== 16) {
                    $this->errors[] = "Baris {$baris}: Nomor KK harus tepat 16 digit (terdeteksi " . strlen($noKK) . " digit).";
                }

                // =================== VALIDASI NIK / KTP ===================

                $nik = $this->digits($row['nomor_ktp'] ?? '');

                if (empty($nik)) {
                    $this->errors[] = "Baris {$baris}: Nomor KTP kosong.";
                } elseif (strlen($nik) !== 16) {
                    $this->errors[] = "Baris {$baris}: Nomor KTP/NIK harus tepat 16 digit (terdeteksi " . strlen($nik) . " digit).";
                }

                // =================== VALIDASI NAMA ===================

                if (empty(trim($row['nama'] ?? ''))) {
                    $this->errors[] = "Baris {$baris}: Nama kosong.";
                }

                // =================== CEK TANGGAL LAHIR ===================

                $tanggalLahir = null;

                if (!empty($row['tanggal_lahir'])) {
                    $tanggalLahir = $this->parseTanggalLahir($row['tanggal_lahir']);
                    if ($tanggalLahir === null) {
                        $this->errors[] = "Baris {$baris}: Tanggal lahir tidak valid. Gunakan format dd|mm|yyyy, contoh 25|12|1990.";
                    }
                }

                // Jika validasi baris ini gagal, jangan simpan baris yang gagal.
                if (count($this->errors) > $errorCountBeforeRow) {
                    continue;
                }

                // =================== EKSTRAKSI DUSUN AUTOMATIS ===================

                $alamatMentah = trim($row['alamat'] ?? '');
                $dusun = null;

                if (!empty($alamatMentah)) {
                    // 1. Ekstraksi nama dusun dari alamat
                    if (preg_match('/(?:\b(?:dusun|dusu|dsn)\b|\bds\b)\s+([a-z0-9\s]+?)(?=[,\.\d]|\bjl\b|\brt\b|\brw\b|$)/i', $alamatMentah, $matches)) {
                        $extractedDusun = trim($matches[1]);

                        if (!empty($extractedDusun)) {
                            // 2. Format menjadi Title Case (setiap kata diawali huruf kapital)
                            $dusunFormatted = ucwords(strtolower($extractedDusun));

                            // 3. Mapping untuk penyesuaian nama resmi yang benar (pakai spasi)
                           $mapDusun = [
                                'Gudangrejo'   => 'Gudang Rejo',
                                'Krajanbarat'  => 'Krajan Barat',
                                'Krajantimur'  => 'Krajan Timur',
                                'Kidulpasar'   => 'Kidul Pasar',
                                'Gudangkarang' => 'Gudang Karang',
                                'Curahancar'   => 'Curah Ancar',
                                'Kaliputih'    => 'Kaliputih',
                                'Kali Putih'   => 'Kaliputih',
                            ];

                            // 4. Jika terdeteksi tanpa spasi, ubah ke nama baku. Jika tidak, gunakan nama asli hasil ekstraksi
                            $dusun = $mapDusun[$dusunFormatted] ?? $dusunFormatted;

                            // Potong maksimal 50 karakter demi keamanan DB
                            $dusun = substr($dusun, 0, 50);
                        }
                    }
                }

                // =================== FORMATTING DATA ===================

                $jenisKelamin = null;
                $kelamin = strtoupper(trim($row['kelamin'] ?? ''));
                
                switch ($kelamin) {
                    case 'L':
                        $jenisKelamin = 'Laki-laki';
                        break;
                
                    case 'P':
                        $jenisKelamin = 'Perempuan';
                        break;
                
                    default:
                        $jenisKelamin = null;
                        break;
                }


                $statusPerkawinan = null;
$stsKawin = strtoupper(trim($row['sts_kawin'] ?? ''));

switch ($stsKawin) {
    case 'B':
        $statusPerkawinan = 'Belum Kawin';
        break;

    case 'S':
        $statusPerkawinan = 'Kawin';
        break;

    case 'P':
        $statusPerkawinan = 'Cerai';
        break;

    default:
        $statusPerkawinan = null;
        break;
}

                $nama = ucwords(strtolower(trim($row['nama'])));
                $tempatLahir = ucwords(strtolower(trim($row['tempat_lahir'] ?? '')));

                // =================== SIMPAN KK ===================

                master_kartukeluarga::firstOrCreate(
                    [
                        'no_kk' => $noKK
                    ],
                    [
                        'alamat'     => ucwords(strtolower($alamatMentah)),
                        'dusun'      => $dusun,
                        'rt'         => $row['rt'] ?? null,
                        'rw'         => $row['rw'] ?? null,
                        'desa'       => ucwords(strtolower(trim($row['kelurahan'] ?? ''))),
                        'kecamatan'  => ucwords(strtolower(trim($row['kecamatan'] ?? ''))),
                        'kode_pos'   => 68152,
                        'kabupaten'  => 'Jember',
                        'provinsi'   => 'Jawa Timur'
                    ]
                );

                // =================== SIMPAN PENDUDUK ===================

                master_penduduk::updateOrCreate(
                    [
                        'nik' => $nik
                    ],
                    [
                        'nama_lengkap'      => $nama,
                        'jenis_kelamin'     => $jenisKelamin,
                        'tempat_lahir'      => $tempatLahir,
                        'tanggal_lahir'     => $tanggalLahir,
                        'status_perkawinan' => $statusPerkawinan,
                        'no_kk'             => $noKK
                    ]
                );
            }

            // =================== JIKA ADA ERROR, ROLLBACK TRANSACTION ===================

            if (!empty($this->errors)) {
                // Lempar exception dengan format JSON agar bisa didecode oleh Controller
                throw new Exception(json_encode($this->errors));
            }
        });
    }
}