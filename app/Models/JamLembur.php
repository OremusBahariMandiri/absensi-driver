<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JamLembur extends Model
{
    use HasFactory;

    protected $table = 'a05_dm_jam_lembur';

    protected $fillable = [
        'id_kode',
        'nama_lembur',
        'jenis_lembur',
        'durasi_dari',
        'durasi_sampai',
        'hari_berlaku',
        'nominal',
        'keterangan',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'hari_berlaku' => 'array',
    ];

    const JENIS = [
        'per_jam'     => 'Lembur Per Jam',
        'hari_libur'  => 'Lembur Hari Libur',
        'jalan_dinas' => 'Jalan Dinas',
    ];

    const HARI = [
        'senin'  => 'Senin',
        'selasa' => 'Selasa',
        'rabu'   => 'Rabu',
        'kamis'  => 'Kamis',
        'jumat'  => 'Jumat',
        'sabtu'  => 'Sabtu',
        'minggu' => 'Minggu',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'id_kode');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by', 'id_kode');
    }

    public static function menitKeJam(int $menit): string
    {
        return sprintf('%02d:%02d', intdiv($menit, 60), $menit % 60);
    }

    public function labelDurasi(): string
    {
        if ($this->jenis_lembur !== 'per_jam' || is_null($this->durasi_dari)) return '-';
        return self::menitKeJam($this->durasi_dari) . ' – ' . self::menitKeJam($this->durasi_sampai);
    }

    public function labelHari(): string
    {
        if (empty($this->hari_berlaku)) return '-';
        $labels = array_map(fn($h) => self::HARI[$h] ?? ucfirst($h), $this->hari_berlaku);
        return implode(', ', $labels);
    }

    public function labelJenis(): string
    {
        return self::JENIS[$this->jenis_lembur] ?? $this->jenis_lembur;
    }
}
