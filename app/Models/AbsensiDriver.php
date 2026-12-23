<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class AbsensiDriver extends Model
{
    use HasFactory;

    protected $table = 'b01_dm_absensi_driver';

    protected $fillable = [
        'id_kode',
        'id_kode_a01',
        'wktu_mul_abs',
        'wktu_sel_abs',
        'lat_mul_abs',
        'lng_mul_abs',
        'foto_mul_abs',
        'foto_mul_abs_hash',
        'lat_sel_abs',
        'lng_sel_abs',
        'foto_sel_abs',
        'foto_sel_abs_hash',
        'is_tambahan',
        'is_hari_libur_nasional',
        'is_jalan_dinas',
        'basis_perhitungan',
        'wktu_reminder_laporan_terkirim',
        'wktu_reminder_laporan_1_terkirim',
        'wktu_reminder_laporan_2_terkirim',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'wktu_mul_abs'                    => 'datetime',
        'wktu_sel_abs'                    => 'datetime',
        'is_tambahan'                     => 'boolean',
        'is_hari_libur_nasional'          => 'boolean',
        'is_jalan_dinas'                  => 'boolean',
        'wktu_reminder_laporan_terkirim'  => 'datetime',
        'wktu_reminder_laporan_1_terkirim' => 'datetime',
        'wktu_reminder_laporan_2_terkirim' => 'datetime',
    ];

    /**
     * Relasi ke tabel a01_dm_user
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'id_kode_a01', 'id_kode');
    }

    /**
     * Relasi ke tabel b02_dm_pekerjaan_driver
     */
    public function pekerjaanDriver()
    {
        return $this->hasMany(PekerjaanDriver::class, 'id_kode_b01', 'id_kode');
    }

    /**
     * Laporan harian (1 per absensi)
     */
    public function laporanHarian()
    {
        return $this->hasOne(PekerjaanDriver::class, 'id_kode_b01', 'id_kode');
    }

    /**
     * Berapa hari tempo yang diberikan untuk melengkapi laporan kegiatan
     * setelah absen pulang.
     */
    public const TEMPO_LAPORAN_HARI = 2;

    /**
     * Batas waktu (deadline) melengkapi laporan kegiatan, dihitung
     * TEMPO_LAPORAN_HARI hari setelah absen pulang. Null jika belum absen pulang.
     */
    public function getBatasLaporanAttribute(): ?Carbon
    {
        if (!$this->wktu_sel_abs) {
            return null;
        }

        return $this->wktu_sel_abs->copy()->addDays(self::TEMPO_LAPORAN_HARI);
    }

    /**
     * Apakah laporan kegiatan (laporanHarian) untuk absensi ini sudah lengkap
     * (laporan dibuat dan sudah ditutup / diselesaikan).
     */
    public function getLaporanLengkapAttribute(): bool
    {
        $laporan = $this->laporanHarian;

        return $laporan !== null && $laporan->wktu_sel_keg !== null;
    }

    /**
     * Status laporan kegiatan untuk absensi ini:
     * - 'berjalan'  : belum absen pulang (sesi masih aktif)
     * - 'lengkap'   : sudah absen pulang dan laporan sudah diselesaikan
     * - 'menunggu'  : sudah absen pulang, laporan belum selesai, masih dalam tempo
     * - 'terlambat' : sudah absen pulang, laporan belum selesai, tempo lewat
     */
    public function getStatusLaporanAttribute(): string
    {
        if (!$this->wktu_sel_abs) {
            return 'berjalan';
        }

        if ($this->laporan_lengkap) {
            return 'lengkap';
        }

        $batas = $this->batas_laporan;

        return ($batas && now()->greaterThan($batas)) ? 'terlambat' : 'menunggu';
    }

    /**
     * Cari absensi milik user yang masih membutuhkan laporan kegiatan:
     * diprioritaskan sesi yang masih aktif (belum absen pulang), jika tidak ada
     * maka absensi terakhir yang sudah absen pulang namun laporannya belum lengkap.
     */
    /**
     * Link Google Maps untuk koordinat absen masuk (jika tersedia).
     */
    public function getMapsUrlMulAttribute(): ?string
    {
        if ($this->lat_mul_abs === null || $this->lng_mul_abs === null) {
            return null;
        }

        return "https://www.google.com/maps?q={$this->lat_mul_abs},{$this->lng_mul_abs}";
    }

    /**
     * Link Google Maps untuk koordinat absen pulang (jika tersedia).
     */
    public function getMapsUrlSelAttribute(): ?string
    {
        if ($this->lat_sel_abs === null || $this->lng_sel_abs === null) {
            return null;
        }

        return "https://www.google.com/maps?q={$this->lat_sel_abs},{$this->lng_sel_abs}";
    }

    /**
     * Apakah laporan kegiatan (dan waktu absensi) untuk sesi ini masih boleh
     * diubah oleh driver pemilik. Berbeda dari status_laporan: laporan yang
     * SUDAH selesai (lengkap) tetap boleh diedit (misal ada kesalahan input)
     * selama masih dalam tempo TEMPO_LAPORAN_HARI sejak absen pulang. Begitu
     * tempo itu lewat, laporan terkunci total — baik yang sudah selesai
     * maupun yang belum. Sesi yang masih aktif (belum absen pulang) selalu
     * boleh diedit karena belum ada batas waktu yang berlaku.
     */
    public function getBolehEditLaporanAttribute(): bool
    {
        if (!$this->wktu_sel_abs) {
            return true;
        }

        $batas = $this->batas_laporan;

        return !$batas || now()->lessThanOrEqualTo($batas);
    }

    public static function perluLaporan(string $idKodeUser): ?self
    {
        return static::query()
            ->perluLaporanScope($idKodeUser)
            ->orderBy('wktu_mul_abs', 'desc')
            ->first();
    }

    /**
     * Semua absensi milik user yang laporan kegiatannya masih perlu
     * dilengkapi (aktif, atau sudah absen pulang tapi laporan belum lengkap).
     * Beda dari perluLaporan() yang cuma ambil satu (paling baru), ini
     * mengambil SEMUANYA — dipakai untuk menampilkan daftar lengkap di
     * halaman absensi, bukan cuma 1 item.
     */
    public static function semuaPerluLaporan(string $idKodeUser)
    {
        return static::query()
            ->perluLaporanScope($idKodeUser)
            ->orderBy('wktu_mul_abs', 'desc')
            ->get();
    }

    public function scopePerluLaporanScope($query, string $idKodeUser)
    {
        return $query->where('id_kode_a01', $idKodeUser)
            ->where(function ($q) {
                $q->whereNull('wktu_sel_abs')
                  ->orWhereDoesntHave('laporanHarian', function ($q2) {
                      $q2->whereNotNull('wktu_sel_keg');
                  });
            });
    }
}