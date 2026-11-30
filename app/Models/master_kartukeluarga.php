<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class master_kartukeluarga extends Model
{
    use HasFactory;

    protected $table = 'master_kartukeluargas';
    protected $primaryKey = 'no_kk'; // Definisikan no_kk sebagai primary key
    public $incrementing = false; // Karena no_kk bukan auto-increment
    protected $keyType = 'string'; // Jika no_kk bertipe string
    public $timestamps = true;


    protected $fillable = [
        'no_kk',
        'alamat',
        'rt',
        'rw',
        'dusun',
        'desa',
        'kecamatan',
        'kode_pos',
        'kabupaten',
        'provinsi',
        'tanggal_dibuat',
    ];

    public function penduduk() {
        return $this->hasOne(master_penduduk::class, 'no_kk', 'no_kk');
    }

    public function anggota() {
        return $this->hasMany(master_penduduk::class, 'no_kk', 'no_kk')
            ->orderByRaw("FIELD(status_keluarga, 'KEPALA KELUARGA', 'Kepala Keluarga', 'SUAMI', 'ISTRI', 'ANAK', 'MENANTU', 'ORANG TUA', 'MERTUA', 'PEMBANTU', 'FAMILI LAIN')");
    }

    public function anggotas() {
        return $this->anggota();
    }
}


