<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Template Excel import Master Kartu Keluarga.
 * Kolom sesuai atribut tabel master_kartukeluargas.
 */
class KartuKeluargaTemplateExport implements FromCollection, WithHeadings, \Maatwebsite\Excel\Concerns\WithColumnFormatting
{
    public function headings(): array
    {
        return [
            'Kecamatan',
            'Kelurahan',
            'Nomor KK',
            'Nomor KTP',
            'Nama',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Status Kawin',
            'Kelamin',
            'Alamat',
            'RT',
            'RW',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'C' => '@',
            'D' => '@',
            'K' => '@',
            'L' => '@',
        ];
    }

    public function collection(): Collection
    {
        return collect([
            [
                'Rambipuji',
                'Rambipuji',
                '3175091501230022',
                '3508160711800001',
                'Contoh Nama',
                'Jember',
                '25|12|1990',
                'S',
                'L',
                'Dusun Krajan RT 001 RW 002',
                "001",
                "002",
            ],
        ]);
    }
}
