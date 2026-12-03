<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    protected $table = 'm01_dm_role';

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
        'nama_role',
        'slug',
        'keterangan',
        'is_system',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    /**
     * Pengguna yang memakai role ini (dicocokkan lewat slug, karena kolom
     * a01_dm_user.role menyimpan slug role, bukan id_kode).
     */
    public function users()
    {
        return $this->hasMany(User::class, 'role', 'slug');
    }

    /**
     * Baris matriks izin (per menu) milik role ini.
     */
    public function rolePermissions()
    {
        return $this->hasMany(RolePermission::class, 'id_role', 'id_kode');
    }
}
