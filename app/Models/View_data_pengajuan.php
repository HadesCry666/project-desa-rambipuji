<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class View_data_pengajuan extends Model
{
    use HasFactory;

    protected $table = 'view_data_pengajuan';
    protected $primaryKey = 'id_pengajuan';

    // Jika view tidak punya primary key, disable incrementing dan timestamps
    public $incrementing = false;
    public $timestamps = false;

    /**
     * Relasi ke akun pemohon (master_akun) berdasarkan NIK
     */
    public function akun()
    {
        return $this->belongsTo(master_akun::class, 'nik', 'nik');
    }

    /**
     * Relasi ke master surat
     */
    public function surat()
    {
        return $this->belongsTo(master_surat::class, 'id_surat', 'id_surat');
    }

    /**
     * Helper accessor untuk nomor HP akun pemohon
     */
    public function getNoHpAttribute()
    {
        return $this->akun ? $this->akun->no_hp : null;
    }
}
