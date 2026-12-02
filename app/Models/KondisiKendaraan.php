<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KondisiKendaraan extends Model
{
    use HasFactory;

    protected $table = 'b04_dm_kondisi_kendaraan';

    protected $fillable = [
        'id_kode',
        'id_kode_b02',
        'id_kode_a03',
        'km_awal',
        'km_akhir',
        'bbm_awal',
        'bbm_akhir',
        'saldo_awal_etoll',
        'saldo_akhir_etoll',
        'saldo_kas_awal',
        'saldo_kas_akhir',
        'kebersihan_awal',
        'kebersihan_akhir',
        'catatan_awal',
        'catatan_akhir',
        'foto_msk_1',
        'foto_msk_2',
        'foto_msk_3',
        'foto_plg_1',
        'foto_plg_2',
        'foto_plg_3',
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
}
