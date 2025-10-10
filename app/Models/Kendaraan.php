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
     * Get the absences that used this vehicle.
     */
    // public function absensiDriver()
    // {
    //     return $this->hasMany(AbsensiDriver::class, 'id_kode_a03', 'id_kode');
    // }
}