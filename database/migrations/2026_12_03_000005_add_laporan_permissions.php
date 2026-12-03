<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tambah permission untuk halaman-halaman Laporan (Rekap Absensi,
     * Presensi Bulanan, Upah Lembur Bulanan) yang sebelumnya cuma dicek
     * lewat role statis (isAdmin/isSuperAdmin), belum bisa diatur lewat RBAC.
     */
    public function up(): void
    {
        $now = now();

        $lastId = DB::table('m02_dm_permission')->orderBy('id', 'desc')->value('id') ?? 0;
        $nextNumber = $lastId + 1;

        $newPermissions = [
            ['menu_kode' => 'absensi-report',   'nama_menu' => 'Rekap Absensi'],
            ['menu_kode' => 'presensi-bulanan', 'nama_menu' => 'Presensi Bulanan'],
            ['menu_kode' => 'upah-lembur',      'nama_menu' => 'Upah Lembur Bulanan'],
        ];

        $insertedIdKode = [];
        foreach ($newPermissions as $perm) {
            // Hindari duplikat kalau migrasi ini tidak sengaja dijalankan 2x di environment berbeda.
            if (DB::table('m02_dm_permission')->where('menu_kode', $perm['menu_kode'])->exists()) {
                continue;
            }

            $idKode = 'PERM' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
            $nextNumber++;

            DB::table('m02_dm_permission')->insert([
                'id_kode' => $idKode,
                'menu_kode' => $perm['menu_kode'],
                'nama_menu' => $perm['nama_menu'],
                'kelompok' => 'Laporan',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $insertedIdKode[$perm['menu_kode']] = $idKode;
        }

        // Berikan akses penuh ke Super Admin & Admin secara default (supaya admin
        // yang sudah ada tidak mendadak kehilangan akses ke laporan setelah migrasi ini).
        $roles = DB::table('m01_dm_role')->pluck('id_kode', 'slug');

        foreach ($insertedIdKode as $menuKode => $idPermission) {
            foreach (['superadmin', 'admin'] as $slug) {
                if (!isset($roles[$slug])) {
                    continue;
                }
                DB::table('m03_dm_role_permission')->insert([
                    'id_role' => $roles[$slug],
                    'id_permission' => $idPermission,
                    'tambah_acs' => true,
                    'ubah_acs' => true,
                    'hapus_acs' => true,
                    'download_acs' => true,
                    'detail_acs' => true,
                    'monitoring_acs' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        $menuKodes = ['absensi-report', 'presensi-bulanan', 'upah-lembur'];
        $idPermissions = DB::table('m02_dm_permission')->whereIn('menu_kode', $menuKodes)->pluck('id_kode');
        DB::table('m03_dm_role_permission')->whereIn('id_permission', $idPermissions)->delete();
        DB::table('m02_dm_permission')->whereIn('menu_kode', $menuKodes)->delete();
    }
};
