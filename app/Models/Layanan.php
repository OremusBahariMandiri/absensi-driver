<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Layanan extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'a04_dm_layanan';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_kode',
        'nama_layanan',
        'ket_layanan',
        'created_by',
        'updated_by'
    ];

    /**
     * Get the user that created this service.
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'id_kode');
    }

    /**
     * Get the user that updated this service.
     */
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by', 'id_kode');
    }

    /**
     * Kegiatan (dalam laporan harian driver) yang memakai layanan ini.
     * (Dulu relasi ini salah mengarah ke tabel absensi lewat kolom
     * id_kode_a04 yang sebenarnya sudah dipindah ke tabel kegiatan sejak
     * redesign laporan harian - diperbaiki supaya tidak error waktu dipakai
     * untuk cek data terkait sebelum hapus layanan.)
     */
    public function kegiatanPekerjaan()
    {
        return $this->hasMany(KegiatanPekerjaan::class, 'id_kode_a04', 'id_kode');
    }
}