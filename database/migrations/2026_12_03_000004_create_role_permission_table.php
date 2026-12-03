<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('m03_dm_role_permission', function (Blueprint $table) {
            $table->id();
            $table->string('id_role');
            $table->string('id_permission');
            $table->boolean('tambah_acs')->default(false);
            $table->boolean('ubah_acs')->default(false);
            $table->boolean('hapus_acs')->default(false);
            $table->boolean('download_acs')->default(false);
            $table->boolean('detail_acs')->default(false);
            $table->boolean('monitoring_acs')->default(false);
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('id_role')->references('id_kode')->on('m01_dm_role')->onDelete('cascade');
            $table->foreign('id_permission')->references('id_kode')->on('m02_dm_permission')->onDelete('cascade');
            $table->unique(['id_role', 'id_permission']);
        });

        // Seed default: Admin mendapat akses penuh ke semua menu operasional & data master
        // (kecuali Manajemen Role/Permission yang hanya untuk Super Admin).
        // Super Admin sebenarnya otomatis bypass semua pengecekan (lihat User::hasAccess()),
        // tapi tetap diisi penuh di sini supaya tampil konsisten di matriks.
        $now = now();
        $roles = DB::table('m01_dm_role')->pluck('id_kode', 'slug');
        $permissions = DB::table('m02_dm_permission')->pluck('id_kode', 'menu_kode');

        $rows = [];

        foreach ($permissions as $menuKode => $idPermission) {
            // Super Admin: penuh di semua menu
            $rows[] = [
                'id_role' => $roles['superadmin'],
                'id_permission' => $idPermission,
                'tambah_acs' => true,
                'ubah_acs' => true,
                'hapus_acs' => true,
                'download_acs' => true,
                'detail_acs' => true,
                'monitoring_acs' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            // Admin: penuh kecuali menu Role & Permission (hanya Super Admin)
            $isSecurityMenu = in_array($menuKode, ['role', 'permission']);
            $rows[] = [
                'id_role' => $roles['admin'],
                'id_permission' => $idPermission,
                'tambah_acs' => !$isSecurityMenu,
                'ubah_acs' => !$isSecurityMenu,
                'hapus_acs' => !$isSecurityMenu,
                'download_acs' => !$isSecurityMenu,
                'detail_acs' => !$isSecurityMenu,
                'monitoring_acs' => !$isSecurityMenu,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // Driver: tidak diberi akses menu manapun (driver pakai halaman
        // Absensi Driver miliknya sendiri yang dicek lewat kepemilikan data, bukan menu ini).
        DB::table('m03_dm_role_permission')->insert($rows);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m03_dm_role_permission');
    }
};
