<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Daftarkan menu "Pengaturan Notifikasi Absensi" (dropdown Developer)
     * ke sistem hak akses (RBAC), sama seperti menu Pengaturan SMTP.
     *
     * Berbeda dari Pengaturan SMTP: menu ini TIDAK menyimpan kredensial,
     * jadi default akses diberikan ke Super Admin & Admin sekaligus
     * (mengikuti pola menu Approval / Laporan sebelumnya).
     */
    public function up(): void
    {
        $now = now();

        if (DB::table('m02_dm_permission')->where('menu_kode', 'pengaturan-notifikasi-absensi')->exists()) {
            return;
        }

        $lastId = DB::table('m02_dm_permission')->orderBy('id', 'desc')->value('id') ?? 0;
        $idKode = 'PERM' . str_pad($lastId + 1, 3, '0', STR_PAD_LEFT);

        DB::table('m02_dm_permission')->insert([
            'id_kode'    => $idKode,
            'menu_kode'  => 'pengaturan-notifikasi-absensi',
            'nama_menu'  => 'Pengaturan Notifikasi Absensi',
            'kelompok'   => 'Developer',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $roles = DB::table('m01_dm_role')->pluck('id_kode', 'slug');

        foreach (['superadmin', 'admin'] as $slug) {
            if (!isset($roles[$slug])) {
                continue;
            }
            DB::table('m03_dm_role_permission')->insert([
                'id_role'        => $roles[$slug],
                'id_permission'  => $idKode,
                'tambah_acs'     => true,
                'ubah_acs'       => true,
                'hapus_acs'      => true,
                'download_acs'   => true,
                'detail_acs'     => true,
                'monitoring_acs' => true,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
        }
    }

    public function down(): void
    {
        $idPermission = DB::table('m02_dm_permission')->where('menu_kode', 'pengaturan-notifikasi-absensi')->value('id_kode');
        if ($idPermission) {
            DB::table('m03_dm_role_permission')->where('id_permission', $idPermission)->delete();
            DB::table('m02_dm_permission')->where('menu_kode', 'pengaturan-notifikasi-absensi')->delete();
        }
    }
};
