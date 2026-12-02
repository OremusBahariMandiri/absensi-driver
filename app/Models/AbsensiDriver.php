<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AbsensiDriver extends Model
{
    use HasFactory;

    protected $table = 'b01_dm_absensi_driver';

    protected $fillable = [
        'id_kode',
        'id_kode_a01',
        'wktu_mul_abs',
        'wktu_sel_abs',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'wktu_mul_abs' => 'datetime',
        'wktu_sel_abs' => 'datetime',
    ];

    /**
     * Relasi ke tabel a01_dm_user
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'id_kode_a01', 'id_kode');
    }

    /**
     * Relasi ke tabel b02_dm_pekerjaan_driver
     */
    public function pekerjaanDriver()
    {
        return $this->hasMany(PekerjaanDriver::class, 'id_kode_b01', 'id_kode');
    }

    /**
     * Laporan harian (1 per absensi)
     */
    public function laporanHarian()
    {
        return $this->hasOne(PekerjaanDriver::class, 'id_kode_b01', 'id_kode');
    }
}