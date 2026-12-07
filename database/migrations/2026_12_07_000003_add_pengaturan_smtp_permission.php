<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Daftarkan menu "Pengaturan SMTP" (dropdown Developer) ke sistem hak
     * akses (RBAC) supaya bisa diatur per-role lewat halaman Pengaturan >
     * Hak Akses — sama seperti menu Laporan & Approval sebelumnya.
     *
     * Berbeda dari migrasi permission lain: default HANYA Super Admin yang
     * diberi akses (TIDAK ikut diberikan ke role "admin" secara otomatis),
     * karena menu ini menyimpan kredensial SMTP — Super Admin yang nanti
     * bisa membagikan akses ke role lain lewat Pengaturan > Hak Akses kalau
     * memang diperlukan.
     */
    public function up(): void
    {
        $now = now();

        if (DB::table('m02_dm_permission')->where('menu_kode', 'pengaturan-smtp')->exists()) {
            return;
        }

        $lastId = DB::table('m02_dm_permission')->orderBy('id', 'desc')->value('id') ?? 0;
        $idKode = 'PERM' . str_pad($lastId + 1, 3, '0', STR_PAD_LEFT);

        DB::table('m02_dm_permission')->insert([
            'id_kode'    => $idKode,
            'menu_kode'  => 'pengaturan-smtp',
            'nama_menu'  => 'Pengaturan SMTP',
            'kelompok'   => 'Developer',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Super Admin sebenarnya otomatis bypass semua pengecekan hasAccess()
        // (lihat User::hasAccess()), tapi tetap diisi di sini supaya tampil
        // konsisten (penuh) di matriks Pengaturan > Hak Akses.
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
        $idPermission = DB::table('m02_dm_permission')->where('menu_kode', 'pengaturan-smtp')->value('id_kode');
        if ($idPermission) {
            DB::table('m03_dm_role_permission')->where('id_permission', $idPermission)->delete();
            DB::table('m02_dm_permission')->where('menu_kode', 'pengaturan-smtp')->delete();
        }
    }
};
