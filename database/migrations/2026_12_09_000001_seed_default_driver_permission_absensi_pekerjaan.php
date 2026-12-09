<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Role Driver sebelumnya sengaja tidak diberi baris permission apa pun
     * untuk menu "absensi-driver" & "pekerjaan-driver" — akses driver ke
     * data miliknya sendiri dibatasi murni lewat kepemilikan data + tempo
     * laporan (lihat AbsensiDriverController & PekerjaanDriverController).
     *
     * Sekarang ditambahkan pengecekan hak akses RBAC juga untuk driver di
     * kedua controller tsb (supaya admin bisa mencabut hak 'ubah'/'hapus'
     * driver lewat halaman Permission), sehingga role Driver perlu punya
     * baris permission di kedua menu ini. Migration ini menambahkan baris
     * default AKSES PENUH untuk role Driver pada KEDUA menu (dipisah,
     * bukan digabung — "Edit Absensi" dan "Edit Laporan Pekerjaan" adalah
     * 2 fitur berbeda yang perlu bisa diatur independen), supaya perilaku
     * yang berjalan sekarang (driver bisa edit miliknya sendiri) tidak
     * berubah. Admin bisa mencabut centang 'ubah'/'hapus' salah satu atau
     * kedua menu ini kapan saja dari halaman Permission untuk membatasi
     * driver.
     */
    public function up(): void
    {
        // Perjelas nama kedua menu di matriks Permission supaya tidak
        // membingungkan mana yang mengatur apa — ini TETAP 2 menu terpisah,
        // cuma namanya dipertegas.
        DB::table('m02_dm_permission')->where('menu_kode', 'absensi-driver')->update([
            'nama_menu' => 'Absensi Driver (Jam Masuk/Pulang)',
        ]);
        DB::table('m02_dm_permission')->where('menu_kode', 'pekerjaan-driver')->update([
            'nama_menu' => 'Pekerjaan Driver (Laporan Kegiatan)',
        ]);

        $driverRoleId = DB::table('m01_dm_role')->where('slug', 'driver')->value('id_kode');

        if (!$driverRoleId) {
            return;
        }

        foreach (['absensi-driver', 'pekerjaan-driver'] as $menuKode) {
            $permId = DB::table('m02_dm_permission')->where('menu_kode', $menuKode)->value('id_kode');

            if (!$permId) {
                continue;
            }

            $sudahAda = DB::table('m03_dm_role_permission')
                ->where('id_role', $driverRoleId)
                ->where('id_permission', $permId)
                ->exists();

            if (!$sudahAda) {
                DB::table('m03_dm_role_permission')->insert([
                    'id_role' => $driverRoleId,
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
        $driverRoleId = DB::table('m01_dm_role')->where('slug', 'driver')->value('id_kode');
        if (!$driverRoleId) {
            return;
        }

        $permIds = DB::table('m02_dm_permission')
            ->whereIn('menu_kode', ['absensi-driver', 'pekerjaan-driver'])
            ->pluck('id_kode');

        DB::table('m03_dm_role_permission')
            ->where('id_role', $driverRoleId)
            ->whereIn('id_permission', $permIds)
            ->delete();
    }
};
