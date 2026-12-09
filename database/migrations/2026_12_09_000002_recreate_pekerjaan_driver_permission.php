<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Migration sebelumnya (2026_12_09_000000, sekarang sudah dihapus dari
     * repo tapi SEMPAT JALAN di beberapa server) menghapus menu permission
     * "pekerjaan-driver" saat menggabungkannya ke "absensi-driver". Migration
     * itu sudah dibatalkan arahnya (2 fitur ini tetap harus terpisah), tapi
     * baris menu "pekerjaan-driver" yang terlanjur terhapus tidak otomatis
     * kembali hanya dengan menghapus file migration-nya dari repo — makanya
     * menu ini sempat hilang total dari matriks Permission di beberapa server
     * yang sudah migrate duluan.
     *
     * Migration ini membuat ulang menu "pekerjaan-driver" KALAU belum ada,
     * dan mengembalikan akses penuh untuk role Superadmin, Admin, & Driver
     * (meniru pola seed asli di create_role_permission_table), supaya
     * server yang terlanjur kena masalah ini pulih ke kondisi semula. Server
     * yang belum pernah migrate sampai ke migration bermasalah itu tidak
     * terpengaruh sama sekali oleh migration ini (menu sudah ada -> dilewati).
     */
    public function up(): void
    {
        $permId = DB::table('m02_dm_permission')->where('menu_kode', 'pekerjaan-driver')->value('id_kode');

        if (!$permId) {
            // Cari id_kode PERMxxx berikutnya yang belum dipakai.
            $existingCodes = DB::table('m02_dm_permission')->pluck('id_kode')->all();
            $n = 1;
            do {
                $permId = 'PERM' . str_pad((string) $n, 3, '0', STR_PAD_LEFT);
                $n++;
            } while (in_array($permId, $existingCodes, true));

            DB::table('m02_dm_permission')->insert([
                'id_kode' => $permId,
                'menu_kode' => 'pekerjaan-driver',
                'nama_menu' => 'Pekerjaan Driver (Laporan Kegiatan)',
                'kelompok' => 'Operasional',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            // Kalau sudah ada (server yang tidak kena masalah ini), cukup
            // perjelas namanya saja, konsisten dengan migration sebelumnya.
            DB::table('m02_dm_permission')->where('id_kode', $permId)->update([
                'nama_menu' => 'Pekerjaan Driver (Laporan Kegiatan)',
            ]);
        }

        // Pulihkan akses: Superadmin & Admin full (pola sama seperti seed
        // awal di migration create_role_permission_table), Driver full juga
        // (konsisten dengan menu "absensi-driver" yang sudah diberi akses
        // default penuh di migration seed_default_driver_permission...).
        $rolesFullAccess = DB::table('m01_dm_role')
            ->whereIn('slug', ['superadmin', 'admin', 'driver'])
            ->pluck('id_kode', 'slug');

        foreach ($rolesFullAccess as $slug => $idRole) {
            $sudahAda = DB::table('m03_dm_role_permission')
                ->where('id_role', $idRole)
                ->where('id_permission', $permId)
                ->exists();

            if (!$sudahAda) {
                DB::table('m03_dm_role_permission')->insert([
                    'id_role' => $idRole,
                    'id_permission' => $permId,
                    'tambah_acs' => true,
                    'ubah_acs' => true,
                    'hapus_acs' => true,
                    'download_acs' => true,
                    'detail_acs' => true,
                    'monitoring_acs' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        //
    }
};
