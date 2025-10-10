<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PekerjaanDriver extends Model
{
    use HasFactory;

    protected $table = 'b02_dm_pekerjaan_driver';

    protected $fillable = [
        'id_kode',
        'id_kode_b01',
        'id_kode_a03',
        'id_kode_a04',
        'ket_kegiatan',
        'lok_mul_keg',
        'lok_sel_keg',
        'wktu_mul_keg',
        'wktu_sel_keg',
        'km_awal_kend',
        'km_akhir_kend',
        'bbm_awal',
        'bbm_akhir',
        'saldo_awal_etoll',
        'saldo_akhir_etoll',
        'saldo_kas_awal',
        'saldo_kas_akhir',
        'kebersihan_awal_kend',
        'kebersihan_akhir_kend',
        'catatan_awal_keg',
        'catatan_akhir_keg',
        'foto_abs_msk_1',
        'foto_abs_msk_2',
        'foto_abs_msk_3',
        'foto_abs_plg_1',
        'foto_abs_plg_2',
        'foto_abs_plg_3',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'wktu_mul_keg' => 'datetime',
        'wktu_sel_keg' => 'datetime',
    ];

    /**
     * Relasi ke tabel b01_dm_absensi_driver
     */
    public function absensiDriver()
    {
        return $this->belongsTo(AbsensiDriver::class, 'id_kode_b01', 'id_kode');
    }

    /**
     * Relasi ke tabel a03_dm_kendaraan
     */
    public function kendaraan()
    {
        return $this->belongsTo(Kendaraan::class, 'id_kode_a03', 'id_kode');
    }

    /**
     * Relasi ke tabel a04_dm_layanan
     */
    public function layanan()
    {
        return $this->belongsTo(Layanan::class, 'id_kode_a04', 'id_kode');
    }
}