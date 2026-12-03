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
        Schema::create('m01_dm_role', function (Blueprint $table) {
            $table->id();
            $table->string('id_kode')->unique();
            $table->string('nama_role');
            $table->string('slug')->unique(); // nilai yang disimpan di a01_dm_user.role
            $table->string('keterangan')->nullable();
            $table->boolean('is_system')->default(false); // role bawaan sistem, tidak bisa dihapus
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamps();
        });

        // Seed role bawaan yang sudah dipakai di aplikasi (superadmin, admin, driver)
        // supaya user yang sudah ada tetap jalan tanpa perlu migrasi data manual.
        $now = now();
        DB::table('m01_dm_role')->insert([
            [
                'id_kode' => 'ROLE001',
                'nama_role' => 'Super Admin',
                'slug' => 'superadmin',
                'keterangan' => 'Memiliki semua akses ke seluruh fitur aplikasi secara otomatis.',
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id_kode' => 'ROLE002',
                'nama_role' => 'Admin',
                'slug' => 'admin',
                'keterangan' => 'Mengelola data master, absensi, dan pekerjaan driver.',
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id_kode' => 'ROLE003',
                'nama_role' => 'Driver',
                'slug' => 'driver',
                'keterangan' => 'Melakukan absensi dan mengisi laporan pekerjaan harian.',
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m01_dm_role');
    }
};
