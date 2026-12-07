<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use App\Traits\GenerateIdTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request as RequestFacade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pencatat aktivitas (audit trail): login/logout & seluruh CRUD.
 *
 * - Login/logout dicatat lewat listener event Auth (lihat AppServiceProvider::boot()).
 * - Create/update/delete dicatat otomatis lewat listener wildcard event Eloquent
 *   ("eloquent.created: *", dst), jadi TIDAK perlu menambahkan kode apa pun di
 *   masing-masing controller — menambah model baru otomatis ikut tercatat.
 */
class ActivityLogger
{
    use GenerateIdTrait;

    /**
     * Model yang TIDAK dicatat (supaya tabel log sendiri tidak mencatat dirinya
     * sendiri secara berulang / infinite loop).
     */
    protected static array $modelDikecualikan = [
        ActivityLog::class,
    ];

    /**
     * Nama kolom yang nilainya disensor sebelum disimpan ke log (kredensial/token).
     */
    protected static array $kolomSensitif = [
        'password', 'password_kry', 'smtp_password', 'remember_token',
        'share_token', 'share_kode_akses', 'token', 'secret',
    ];

    /**
     * Petakan nama class model ke kode menu RBAC (m02_dm_permission.menu_kode),
     * supaya kolom "modul" di log konsisten dengan menu di aplikasi.
     */
    protected static array $modulPerModel = [
        User::class                               => 'pengguna',
        \App\Models\Kendaraan::class               => 'kendaraan',
        \App\Models\Layanan::class                 => 'layanan',
        \App\Models\JamLembur::class               => 'jam-lembur',
        \App\Models\AbsensiDriver::class           => 'absensi-driver',
        \App\Models\IzinDriver::class              => 'absensi-driver',
        \App\Models\PekerjaanDriver::class         => 'pekerjaan-driver',
        \App\Models\KegiatanPekerjaan::class       => 'pekerjaan-driver',
        \App\Models\KondisiKendaraan::class        => 'kendaraan',
        \App\Models\PengajuanApproval::class       => 'approval',
        \App\Models\ApprovalTahap::class           => 'approval',
        \App\Models\Role::class                    => 'role',
        \App\Models\Permission::class               => 'permission',
        \App\Models\RolePermission::class           => 'role',
        \App\Models\UserAccess::class               => 'pengguna',
        \App\Models\PengaturanSmtp::class           => 'pengaturan-smtp',
        \App\Models\PengaturanNotifikasiAbsensi::class => 'pengaturan-notifikasi-absensi',
    ];

    /**
     * Catat aktivitas dari event Eloquent (created/updated/deleted).
     */
    public function catatModel(string $aksi, ?Model $model): void
    {
        if (!$model || in_array(get_class($model), static::$modelDikecualikan, true)) {
            return;
        }

        try {
            if (!Schema::hasTable('a08_dm_log_aktivitas')) {
                return; // tabel log belum ada, mis. saat migrate pertama kali
            }

            $dataLama = null;
            $dataBaru = null;

            if ($aksi === 'create') {
                $dataBaru = $model->getAttributes();
            } elseif ($aksi === 'update') {
                $dataLama = $model->getOriginal();
                $dataBaru = $model->getChanges();
                // getChanges() juga berisi updated_at setiap kali — tidak masalah,
                // tapi kalau cuma updated_at yang berubah berarti tidak ada
                // perubahan data nyata, jadi tidak perlu dicatat.
                $perubahanNyata = array_diff_key($dataBaru, array_flip(['updated_at']));
                if (empty($perubahanNyata)) {
                    return;
                }
            } elseif ($aksi === 'delete') {
                $dataLama = $model->getOriginal();
            }

            $modul = static::$modulPerModel[get_class($model)] ?? Str::kebab(class_basename($model));

            $this->simpan([
                'aktivitas' => $aksi,
                'modul'     => $modul,
                'model'     => get_class($model),
                'id_data'   => (string) ($model->getKey() ?? ''),
                'deskripsi' => $this->buatDeskripsi($aksi, $model, $modul),
                'data_lama' => $this->sensorData($dataLama),
                'data_baru' => $this->sensorData($dataBaru),
            ]);
        } catch (Throwable $e) {
            // Logging aktivitas tidak boleh sampai membuat proses utama (CRUD) gagal.
            report($e);
        }
    }

    /**
     * Catat aktivitas login/logout/login gagal.
     */
    public function catatAuth(string $aksi, ?User $user = null, ?string $identitasInput = null): void
    {
        try {
            if (!Schema::hasTable('a08_dm_log_aktivitas')) {
                return;
            }

            $deskripsi = match ($aksi) {
                'login'       => 'Login ke aplikasi.',
                'logout'      => 'Logout dari aplikasi.',
                'login_gagal' => 'Percobaan login gagal' . ($identitasInput ? " (NRK: {$identitasInput})" : '') . '.',
                default       => null,
            };

            $this->simpan([
                'aktivitas' => $aksi,
                'modul'     => 'auth',
                'deskripsi' => $deskripsi,
            ], $user);
        } catch (Throwable $e) {
            report($e);
        }
    }

    protected function simpan(array $data, ?User $userOverride = null): void
    {
        $user = $userOverride ?? (Auth::check() ? Auth::user() : null);

        $idKode = $this->generateId('A08', 'a08_dm_log_aktivitas');

        ActivityLog::create(array_merge([
            'id_kode'      => $idKode,
            'id_kode_a01'  => $user->id_kode ?? null,
            'user_nrk'     => $user->nrk_kry ?? null,
            'user_nama'    => $user->nama_kry ?? 'System',
            'ip_address'   => RequestFacade::ip(),
            'user_agent'   => Str::limit((string) RequestFacade::header('User-Agent'), 250, ''),
            'created_at'   => now(),
        ], $data));
    }

    protected function buatDeskripsi(string $aksi, Model $model, string $modul): string
    {
        $label = match ($aksi) {
            'create' => 'Menambahkan data',
            'update' => 'Mengubah data',
            'delete' => 'Menghapus data',
            default  => ucfirst($aksi),
        };

        $identitas = $model->getAttribute('id_kode')
            ?? $model->getAttribute('nama_kry')
            ?? $model->getKey();

        return "{$label} pada modul \"{$modul}\" (ID: {$identitas}).";
    }

    protected function sensorData(?array $data): ?array
    {
        if (!$data) {
            return $data;
        }

        foreach ($data as $kolom => $nilai) {
            foreach (static::$kolomSensitif as $kataKunci) {
                if (stripos($kolom, $kataKunci) !== false) {
                    $data[$kolom] = '••••••••';
                    break;
                }
            }
        }

        return $data;
    }
}
