<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Daftarkan menu "Log Aktivitas" (dropdown Developer) ke RBAC.
     * Berisi audit trail (login/logout + seluruh CRUD) sehingga, berbeda
     * dari menu Developer lainnya, default akses HANYA diberikan ke
     * Super Admin — admin biasa tidak otomatis bisa melihat log ini
     * kecuali diberi izin manual lewat matriks role.
     */
    public function up(): void
    {
        $now = now();

        if (DB::table('m02_dm_permission')->where('menu_kode', 'log-aktivitas')->exists()) {
            return;
        }

        $lastId = DB::table('m02_dm_permission')->orderBy('id', 'desc')->value('id') ?? 0;
        $idKode = 'PERM' . str_pad($lastId + 1, 3, '0', STR_PAD_LEFT);

        DB::table('m02_dm_permission')->insert([
            'id_kode'    => $idKode,
            'menu_kode'  => 'log-aktivitas',
            'nama_menu'  => 'Log Aktivitas',
            'kelompok'   => 'Developer',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $idRoleSuperadmin = DB::table('m01_dm_role')->where('slug', 'superadmin')->value('id_kode');

        if ($idRoleSuperadmin) {
            DB::table('m03_dm_role_permission')->insert([
                'id_role'        => $idRoleSuperadmin,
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
        $idPermission = DB::table('m02_dm_permission')->where('menu_kode', 'log-aktivitas')->value('id_kode');
        if ($idPermission) {
            DB::table('m03_dm_role_permission')->where('id_permission', $idPermission)->delete();
            DB::table('m02_dm_permission')->where('menu_kode', 'log-aktivitas')->delete();
        }
    }
};
