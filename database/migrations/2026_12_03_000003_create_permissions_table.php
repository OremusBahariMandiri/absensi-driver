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
        Schema::create('m02_dm_permission', function (Blueprint $table) {
            $table->id();
            $table->string('id_kode')->unique();
            $table->string('menu_kode')->unique(); // key yang dipakai di hasAccess('menu_kode')
            $table->string('nama_menu');
            $table->string('kelompok')->nullable(); // untuk pengelompokan tampilan, mis. "Data Master"
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamps();
        });

        // Seed daftar menu/fitur yang sudah ada di aplikasi, supaya matriks role
        // langsung terisi tanpa perlu input manual satu-satu.
        $now = now();
        DB::table('m02_dm_permission')->insert([
            ['id_kode' => 'PERM001', 'menu_kode' => 'pengguna',         'nama_menu' => 'Manajemen Pengguna',   'kelompok' => 'Data Master', 'created_at' => $now, 'updated_at' => $now],
            ['id_kode' => 'PERM002', 'menu_kode' => 'kendaraan',        'nama_menu' => 'Manajemen Kendaraan',  'kelompok' => 'Data Master', 'created_at' => $now, 'updated_at' => $now],
            ['id_kode' => 'PERM003', 'menu_kode' => 'layanan',          'nama_menu' => 'Manajemen Layanan',    'kelompok' => 'Data Master', 'created_at' => $now, 'updated_at' => $now],
            ['id_kode' => 'PERM004', 'menu_kode' => 'jam-lembur',       'nama_menu' => 'Data Lembur',          'kelompok' => 'Data Master', 'created_at' => $now, 'updated_at' => $now],
            ['id_kode' => 'PERM005', 'menu_kode' => 'absensi-driver',   'nama_menu' => 'Absensi Driver',       'kelompok' => 'Operasional', 'created_at' => $now, 'updated_at' => $now],
            ['id_kode' => 'PERM006', 'menu_kode' => 'pekerjaan-driver', 'nama_menu' => 'Pekerjaan Driver',     'kelompok' => 'Operasional', 'created_at' => $now, 'updated_at' => $now],
            ['id_kode' => 'PERM007', 'menu_kode' => 'role',             'nama_menu' => 'Manajemen Role',       'kelompok' => 'Keamanan',    'created_at' => $now, 'updated_at' => $now],
            ['id_kode' => 'PERM008', 'menu_kode' => 'permission',       'nama_menu' => 'Manajemen Permission', 'kelompok' => 'Keamanan',    'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m02_dm_permission');
    }
};
