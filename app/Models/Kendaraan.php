<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kendaraan extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'a03_dm_kendaraan';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_kode',
        'nopol_kend',
        'jenis_kend',
        'merk_kend',
        'jenis_spedo',
        'kapasitas_bbm',
        'created_by',
        'updated_by'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'jenis_kend' => 'string',
        'kapasitas_bbm' => 'decimal:2',
    ];

    /**
     * Get the user that created this vehicle.
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'id_kode');
    }

    /**
     * Get the user that updated this vehicle.
     */
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by', 'id_kode');
    }

    /**
     * Get the driver jobs that used this vehicle.
     */
    public function pekerjaanDriver()
    {
        return $this->hasMany(PekerjaanDriver::class, 'id_kode_a03', 'id_kode');
    }

    /**
     * Get the current active job for this vehicle.
     */
    public function currentPekerjaan()
    {
        return $this->pekerjaanDriver()
            ->whereNotNull('wktu_mul_keg')
            ->whereNull('wktu_sel_keg')
            ->latest('wktu_mul_keg')
            ->first();
    }

    /**
     * Check if the vehicle is currently in use
     *
     * @return bool
     */
    public function isInUse()
    {
        return $this->currentPekerjaan() !== null;
    }

    /**
     * Get the current driver using this vehicle
     *
     * @return string|null
     */
    public function currentDriver()
    {
        $pekerjaan = $this->currentPekerjaan();

        if ($pekerjaan) {
            // Get the driver through the relationship chain
            $driver = $pekerjaan->absensiDriver->user ?? null;

            if ($driver) {
                return $driver->nama_kry;
            }
        }

        return 'Tersedia';
    }

    /**
     * Get current driver's ID
     *
     * @return string|null
     */
    public function currentDriverId()
    {
        $pekerjaan = $this->currentPekerjaan();

        if ($pekerjaan) {
            return $pekerjaan->absensiDriver->id_kode_a01 ?? null;
        }

        return null;
    }
}