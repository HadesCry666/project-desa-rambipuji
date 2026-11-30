<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Template Excel import Master Penduduk.
 * Kolom sesuai atribut tabel master_penduduks.
 */
class PendudukTemplateExport implements FromCollection, WithHeadings
{
    public function headings(): array
    {
        return [
            'nik',
            'nama_lengkap',
            'jenis_kelamin',
            'tempat_lahir',
            'tanggal_lahir',
            'agama',
            'pendidikan',
            'pekerjaan',
            'golongan_darah',
            'status_perkawinan',
            'status_keluarga',
            'kewarganegaraan',
            'no_kk',
            'no_kitap',
            'no_paspor',
            'nama_ayah',
            'nama_ibu',
            'tanggal_perkawinan',
        ];
    }

    public function collection(): Collection
    {
        return collect([
            [
                '3508160711800001',
                'Contoh Nama',
                'Laki-laki',
                'Jember',
                '1990-01-15',
                'Islam',
                'SLTA / SEDERAJAT',
                'Wiraswasta',
                'O',
                'Kawin',
                'Kepala Keluarga',
                'WNI',
                '3175091501230022',
                '',
                '',
                'Nama Ayah',
                'Nama Ibu',
                '',
            ],
        ]);
    }
}
