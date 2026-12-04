<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalTahap extends Model
{
    protected $table = 'b06_dm_approval_tahap';

    protected $fillable = [
        'id_kode',
        'id_pengajuan',
        'urutan',
        'label_jabatan',
        'id_kode_user',
        'sembunyikan_nominal',
        'status',
        'catatan',
        'kode_verifikasi',
        'waktu_aksi',
    ];

    protected $casts = [
        'sembunyikan_nominal' => 'boolean',
        'waktu_aksi'          => 'datetime',
    ];

    public function pengajuan()
    {
        return $this->belongsTo(PengajuanApproval::class, 'id_pengajuan', 'id_kode');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'id_kode_user', 'id_kode');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'menunggu'  => 'Menunggu',
            'disetujui' => 'Disetujui',
            'ditolak'   => 'Ditolak',
            default     => ucfirst($this->status),
        };
    }
}
