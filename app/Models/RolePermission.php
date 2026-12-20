<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RolePermission extends Model
{
    use HasFactory;

    protected $table = 'm03_dm_role_permission';

    protected $fillable = [
        'id_role',
        'id_permission',
        'tambah_acs',
        'ubah_acs',
        'hapus_acs',
        'download_acs',
        'pilih_jenis_acs',
        'detail_acs',
        'monitoring_acs',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tambah_acs' => 'boolean',
        'ubah_acs' => 'boolean',
        'hapus_acs' => 'boolean',
        'download_acs' => 'boolean',
        'pilih_jenis_acs' => 'boolean',
        'detail_acs' => 'boolean',
        'monitoring_acs' => 'boolean',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class, 'id_role', 'id_kode');
    }

    public function permission()
    {
        return $this->belongsTo(Permission::class, 'id_permission', 'id_kode');
    }
}
