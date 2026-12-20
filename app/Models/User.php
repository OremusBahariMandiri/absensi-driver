<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'a01_dm_user';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_kode',
        'nrk_kry',
        'nama_kry',
        'email',
        'departemen_kry',
        'jabatan_kry',
        'wilker_kry',
        'password_kry',
        'role', // Changed from is_admin to role
        'jam_kerja',
        'hari_kerja_dari',
        'hari_kerja_sampai',
        'harus_ganti_password',
        'created_by',
        'updated_by'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'harus_ganti_password' => 'boolean',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password_kry',
    ];


    /**
     * Format jam kerja (menit) ke HH:MM
     */
    public function getJamKerjaFormatAttribute(): string
    {
        if (!$this->jam_kerja) return '-';
        $jam   = intdiv($this->jam_kerja, 60);
        $menit = $this->jam_kerja % 60;
        return sprintf('%02d:%02d', $jam, $menit);
    }

    /**
     * Label rentang hari kerja
     */
    public function getHariKerjaLabelAttribute(): string
    {
        $hari = [
            'senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu',
            'kamis' => 'Kamis', 'jumat' => 'Jumat', 'sabtu' => 'Sabtu', 'minggu' => 'Minggu',
        ];
        $dari   = $hari[$this->hari_kerja_dari] ?? ucfirst($this->hari_kerja_dari ?? '');
        $sampai = $hari[$this->hari_kerja_sampai] ?? ucfirst($this->hari_kerja_sampai ?? '');
        if (!$dari && !$sampai) return '-';
        return $dari . ' – ' . $sampai;
    }

    /**
     * Set the user's password.
     *
     * @param string $value
     * @return void
     */
    public function setPasswordKryAttribute($value)
    {
        $this->attributes['password_kry'] = Hash::make($value);
    }

    /**
     * Get the user's access rights. (Legacy, per-user access - sudah digantikan oleh RBAC
     * berbasis role di bawah, tapi relasi ini dibiarkan agar data lama tidak error.)
     */
    public function userAccess()
    {
        return $this->hasMany(UserAccess::class, 'id_kode_a01', 'id_kode');
    }

    /**
     * Role (master) milik user ini. Dicocokkan lewat kolom `role` (berisi slug role)
     * terhadap `m01_dm_role.slug`.
     */
    public function roleData()
    {
        return $this->belongsTo(Role::class, 'role', 'slug');
    }

    /**
     * Get the driver's absences.
     */
    public function absensiDriver()
    {
        return $this->hasMany(AbsensiDriver::class, 'id_kode_a01', 'id_kode');
    }

    /**
     * Get the password attribute for authentication.
     */
    public function getAuthPassword()
    {
        return $this->password_kry;
    }

    /**
     * Check if the user is a superadmin
     *
     * @return bool
     */
    public function isSuperAdmin()
    {
        return $this->role === 'superadmin';
    }

    /**
     * Check if the user is an admin
     *
     * @return bool
     */
    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    /**
     * Check if the user is a driver
     *
     * @return bool
     */
    public function isDriver()
    {
        return $this->role === 'driver';
    }

    /**
     * Check if user has access to a specific menu and operation
     *
     * @param string $menu
     * @param string|null $operation
     * @return bool
     */
    public function hasAccess($menu, $operation = null)
    {
        // Superadmin has all access rights
        if ($this->isSuperAdmin()) {
            return true;
        }

        // RBAC: cari izin dari role (master) milik user, bukan lagi per-user.
        $role = $this->roleData;
        if (!$role) {
            return false;
        }

        foreach ($role->rolePermissions as $access) {
            if (optional($access->permission)->menu_kode === $menu) {
                // If no specific operation is requested, just check if the role has access to this menu
                if ($operation === null) {
                    return true;
                }

                // Check for specific operation
                switch ($operation) {
                    case 'tambah':
                        return (bool)$access->tambah_acs;
                    case 'ubah':
                        return (bool)$access->ubah_acs;
                    case 'hapus':
                        return (bool)$access->hapus_acs;
                    case 'download':
                        return (bool)$access->download_acs;
                    case 'pilih_jenis':
                        return (bool)$access->pilih_jenis_acs;
                    case 'detail':
                        return (bool)$access->detail_acs;
                    case 'monitoring':
                        return (bool)$access->monitoring_acs;
                    default:
                        return false;
                }
            }
        }

        return false;
    }
}