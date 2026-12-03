<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    use HasFactory;

    protected $table = 'm02_dm_permission';

    /**
     * Gunakan id_kode sebagai route key (bukan id auto-increment),
     * supaya URL seperti /roles/ROLE001/matrix bisa langsung di-resolve.
     */
    public function getRouteKeyName()
    {
        return 'id_kode';
    }

    protected $fillable = [
        'id_kode',
        'menu_kode',
        'nama_menu',
        'kelompok',
        'created_by',
        'updated_by',
    ];

    public function rolePermissions()
    {
        return $this->hasMany(RolePermission::class, 'id_permission', 'id_kode');
    }
}
