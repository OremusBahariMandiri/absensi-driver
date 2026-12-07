<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory;

    protected $table = 'a08_dm_log_aktivitas';

    const UPDATED_AT = null; // log tidak pernah diubah, hanya dibuat

    protected $fillable = [
        'id_kode',
        'id_kode_a01',
        'user_nrk',
        'user_nama',
        'aktivitas',
        'modul',
        'model',
        'id_data',
        'deskripsi',
        'data_lama',
        'data_baru',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'data_lama'  => 'array',
        'data_baru'  => 'array',
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_kode_a01', 'id_kode');
    }

    /**
     * Label yang enak dibaca untuk tiap jenis aktivitas.
     */
    public function getAktivitasLabelAttribute(): string
    {
        return match ($this->aktivitas) {
            'login'        => 'Login',
            'logout'       => 'Logout',
            'login_gagal'  => 'Login Gagal',
            'create'       => 'Tambah Data',
            'update'       => 'Ubah Data',
            'delete'       => 'Hapus Data',
            default        => ucfirst($this->aktivitas),
        };
    }

    /**
     * Warna badge Bootstrap untuk tiap jenis aktivitas.
     */
    public function getAktivitasBadgeAttribute(): string
    {
        return match ($this->aktivitas) {
            'login'       => 'bg-success',
            'logout'      => 'bg-secondary',
            'login_gagal' => 'bg-danger',
            'create'      => 'bg-primary',
            'update'      => 'bg-warning text-dark',
            'delete'      => 'bg-danger',
            default       => 'bg-secondary',
        };
    }
}
