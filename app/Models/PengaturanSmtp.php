<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengaturanSmtp extends Model
{
    use HasFactory;

    protected $table = 'a06_dm_pengaturan_smtp';

    protected $fillable = [
        'id_kode',
        'smtp_host',
        'smtp_port',
        'smtp_enkripsi',
        'smtp_username',
        'smtp_password',
        'email_pengirim',
        'nama_pengirim',
        'aktif',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'smtp_password' => 'encrypted',
        'aktif'         => 'boolean',
    ];

    protected $hidden = [
        'smtp_password',
    ];

    const ENKRIPSI = [
        'tls' => 'TLS (STARTTLS)',
        'ssl' => 'SSL',
        ''    => 'Tanpa Enkripsi',
    ];

    /**
     * Ambil baris pengaturan SMTP yang aktif (hanya ada 1 baris yang dipakai).
     * Dibuat static supaya gampang dipanggil dari mana saja (service provider,
     * controller, dsb) tanpa harus query manual berulang-ulang.
     */
    public static function aktif(): ?self
    {
        return static::where('aktif', true)->latest('id')->first();
    }

    public function apakahLengkap(): bool
    {
        return filled($this->smtp_host)
            && filled($this->smtp_port)
            && filled($this->smtp_username)
            && filled($this->smtp_password)
            && filled($this->email_pengirim);
    }
}
