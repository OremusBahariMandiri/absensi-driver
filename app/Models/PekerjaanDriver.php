<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\KegiatanPekerjaan;
use App\Models\KondisiKendaraan;

class PekerjaanDriver extends Model
{
    use HasFactory;

    protected $table = 'b02_dm_pekerjaan_driver';

    protected $fillable = [
        'id_kode',
        'id_kode_b01',
        'lok_mul_keg',
        'lok_sel_keg',
        'wktu_mul_keg',
        'wktu_sel_keg',
        'share_token',
        'catatan_awal_keg',
        'catatan_akhir_keg',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'wktu_mul_keg' => 'datetime',
        'wktu_sel_keg' => 'datetime',
    ];

    public function absensiDriver()
    {
        return $this->belongsTo(AbsensiDriver::class, 'id_kode_b01', 'id_kode');
    }

    public function kegiatan()
    {
        return $this->hasMany(KegiatanPekerjaan::class, 'id_kode_b02', 'id_kode')
                    ->orderBy('urutan');
    }

    public function kondisiKendaraan()
    {
        return $this->hasMany(KondisiKendaraan::class, 'id_kode_b02', 'id_kode');
    }

    /**
     * Kendaraan unik yang digunakan dalam laporan harian ini
     * (diambil dari kegiatan, tanpa duplikat)
     */
    /**
     * Pastikan laporan ini punya share_token publik (dibuat sekali, lalu dipakai terus).
     * Dipanggil saat laporan diselesaikan agar bisa langsung dibagikan ke grup.
     */
    public function ensureShareToken(): string
    {
        if (!$this->share_token) {
            $this->share_token = \Illuminate\Support\Str::random(40);
            $this->save();
        }

        return $this->share_token;
    }

    /**
     * URL publik (tanpa login) untuk laporan kegiatan hari ini.
     */
    public function getShareUrlAttribute(): ?string
    {
        if (!$this->share_token) {
            return null;
        }

        return route('pekerjaan.public', $this->share_token);
    }

    public function kendaraanUnik()
    {
        return $this->hasManyThrough(
            Kendaraan::class,
            KegiatanPekerjaan::class,
            'id_kode_b02',   // FK di kegiatan
            'id_kode',       // FK di kendaraan
            'id_kode',       // local key di pekerjaan
            'id_kode_a03'    // local key di kegiatan
        );
    }
}
