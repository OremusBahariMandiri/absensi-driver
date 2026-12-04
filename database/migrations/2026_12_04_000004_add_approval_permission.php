<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Daftarkan menu "Pengajuan Approval" ke sistem hak akses (RBAC) supaya
     * bisa diatur per-role lewat halaman Pengaturan > Hak Akses, sama seperti
     * menu Laporan (absensi-report, presensi-bulanan, upah-lembur).
     */
    public function up(): void
    {
        $now = now();

        if (DB::table('m02_dm_permission')->where('menu_kode', 'approval')->exists()) {
            return;
        }

        $lastId = DB::table('m02_dm_permission')->orderBy('id', 'desc')->value('id') ?? 0;
        $idKode = 'PERM' . str_pad($lastId + 1, 3, '0', STR_PAD_LEFT);

        DB::table('m02_dm_permission')->insert([
            'id_kode'    => $idKode,
            'menu_kode'  => 'approval',
            'nama_menu'  => 'Pengajuan Approval',
            'kelompok'   => 'Approval',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Berikan akses penuh ke Super Admin & Admin secara default (supaya
        // tidak kehilangan akses ke fitur ini setelah migrasi berjalan).
        // Role lain (mis. driver, atau user yang bertindak sebagai General
        // Affair/Manajer Kesekretariatan) bisa diberi akses "Detail" lewat
        // halaman Pengaturan > Hak Akses supaya bisa melihat & memproses
        // pengajuan approval yang ditujukan ke mereka.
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
        $idPermission = DB::table('m02_dm_permission')->where('menu_kode', 'approval')->value('id_kode');
        if ($idPermission) {
            DB::table('m03_dm_role_permission')->where('id_permission', $idPermission)->delete();
            DB::table('m02_dm_permission')->where('menu_kode', 'approval')->delete();
        }
    }
};
