<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IzinDriver extends Model
{
    use HasFactory;

    protected $table = 'b03_dm_izin_driver';

    protected $fillable = [
        'id_kode',
        'id_kode_a01',
        'tgl_izin',
        'alasan',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tgl_izin' => 'date',
    ];

    /**
     * Relasi ke tabel a01_dm_user (driver yang mengajukan izin).
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'id_kode_a01', 'id_kode');
    }
}
