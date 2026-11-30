<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class master_penduduk extends Model
{
    use HasFactory;

    protected $table = 'master_penduduks';
    protected $primaryKey = 'nik';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = [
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
        'nama_ayah',
        'nama_ibu',
        'tanggal_perkawinan',
        'no_kitap',
        'no_paspor',
    ];

    public function kartuKeluarga() {
        return $this->belongsTo(master_kartukeluarga::class, 'no_kk', 'no_kk');
    }

    public function master_kartukeluarga() {
        return $this->kartuKeluarga();
    }

    public function akun() {
        return $this->hasOne(master_akun::class, 'nik', 'nik');
    }
}
