<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengaturanNotifikasiAbsensi extends Model
{
    use HasFactory;

    protected $table = 'a07_dm_pengaturan_notifikasi_absensi';

    protected $fillable = [
        'id_kode',
        'checkout_aktif',
        'checkout_peringatan_1',
        'checkout_peringatan_2',
        'laporan_aktif',
        'laporan_peringatan_1_jam',
        'laporan_peringatan_2_jam',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'checkout_aktif' => 'boolean',
        'laporan_aktif'  => 'boolean',
    ];

    /**
     * Ambil baris pengaturan yang dipakai (hanya ada 1 baris, dibuat
     * otomatis saat pertama kali disimpan).
     */
    public static function aktif(): ?self
    {
        return static::latest('id')->first();
    }
}
