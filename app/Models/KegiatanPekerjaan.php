<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KegiatanPekerjaan extends Model
{
    use HasFactory;

    protected $table = 'b03_dm_kegiatan_pekerjaan';

    protected $fillable = [
        'id_kode',
        'id_kode_b02',
        'id_kode_a03',
        'id_kode_a04',
        'ket_kegiatan',
        'is_jalan_dinas',
        'urutan',
        'created_by',
        'updated_by',
    ];

    public function pekerjaanDriver()
    {
        return $this->belongsTo(PekerjaanDriver::class, 'id_kode_b02', 'id_kode');
    }

    public function kendaraan()
    {
        return $this->belongsTo(Kendaraan::class, 'id_kode_a03', 'id_kode');
    }

    public function layanan()
    {
        return $this->belongsTo(Layanan::class, 'id_kode_a04', 'id_kode');
    }
}
