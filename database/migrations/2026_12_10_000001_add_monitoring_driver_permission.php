<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Daftarkan menu "Monitoring Driver" ke sistem hak akses (RBAC) sebagai
     * menu TERSENDIRI, terpisah dari "pengguna" dan "absensi-driver".
     *
     * Tujuannya: management yang tidak (dan sengaja tidak) diberi akses ke
     * menu Pengguna / Absensi Driver tetap bisa melihat ringkasan siapa saja
     * driver yang terdaftar, status check-in/check-out hari ini, dan berapa
     * laporan kegiatan yang masih kurang — tanpa diberi akses kelola data
     * (tambah/ubah/hapus) ke menu-menu tersebut. Halaman ini murni read-only,
     * jadi cukup dicek keberadaan akses menu (tanpa operasi spesifik), sama
     * seperti menu "log-aktivitas".
     */
    public function up(): void
    {
        $now = now();

        if (DB::table('m02_dm_permission')->where('menu_kode', 'monitoring-driver')->exists()) {
            return;
        }

        $lastId = DB::table('m02_dm_permission')->orderBy('id', 'desc')->value('id') ?? 0;
        $idKode = 'PERM' . str_pad($lastId + 1, 3, '0', STR_PAD_LEFT);

        DB::table('m02_dm_permission')->insert([
            'id_kode'    => $idKode,
            'menu_kode'  => 'monitoring-driver',
            'nama_menu'  => 'Monitoring Driver',
            'kelompok'   => 'Operasional',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Berikan akses penuh ke Super Admin & Admin secara default. Role lain
        // (mis. "Manajemen"/"GA") bisa diberi akses lewat halaman Pengaturan >
        // Role & Hak Akses, cukup centang salah satu kolom (mis. "Detail")
        // pada baris menu "Monitoring Driver".
        $roles = DB::table('m01_dm_role')->pluck('id_kode', 'slug');

        foreach (['superadmin', 'admin'] as $slug) {
            if (!isset($roles[$slug])) {
                continue;
            }
            DB::table('m03_dm_role_permission')->insert([
                'id_role'        => $roles[$slug],
                'id_permission'  => $idKode,
                'tambah_acs'     => false,
                'ubah_acs'       => false,
                'hapus_acs'      => false,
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
        $idPermission = DB::table('m02_dm_permission')->where('menu_kode', 'monitoring-driver')->value('id_kode');
        if ($idPermission) {
            DB::table('m03_dm_role_permission')->where('id_permission', $idPermission)->delete();
            DB::table('m02_dm_permission')->where('menu_kode', 'monitoring-driver')->delete();
        }
    }
};
