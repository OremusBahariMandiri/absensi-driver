<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanApproval extends Model
{
    protected $table = 'b05_dm_pengajuan_approval';

    protected $fillable = [
        'id_kode',
        'id_kode_a01',
        'nama_pengajuan',
        'periode_awal',
        'periode_akhir',
        'data_snapshot',
        'share_token',
        'share_kode_akses',
        'status',
        'tahap_aktif',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'periode_awal'   => 'date',
        'periode_akhir'  => 'date',
        'data_snapshot'  => 'array',
    ];

    public function driver()
    {
        return $this->belongsTo(User::class, 'id_kode_a01', 'id_kode');
    }

    public function tahap()
    {
        return $this->hasMany(ApprovalTahap::class, 'id_pengajuan', 'id_kode')->orderBy('urutan');
    }

    public function tahapAktif()
    {
        return $this->tahap()->where('urutan', $this->tahap_aktif)->first();
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'berjalan' => 'Berjalan',
            'selesai'  => 'Selesai',
            'ditolak'  => 'Ditolak',
            default    => ucfirst($this->status),
        };
    }
}
