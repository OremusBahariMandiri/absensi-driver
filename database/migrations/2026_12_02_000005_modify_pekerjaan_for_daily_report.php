<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('b02_dm_pekerjaan_driver', function (Blueprint $table) {
            // Drop foreign keys dulu sebelum drop column
            $table->dropForeign(['id_kode_a03']);
            $table->dropForeign(['id_kode_a04']);

            // Hapus kolom yang pindah ke tabel kegiatan (b03)
            $table->dropColumn(['id_kode_a03', 'id_kode_a04', 'ket_kegiatan']);

            // Jika migration 000003 sudah dijalankan, is_jalan_dinas ada di sini — hapus juga
            // Jika belum, kolom ini tidak ada (tidak akan error karena nullable dropColumn)
        });

        // Drop is_jalan_dinas terpisah agar tidak error jika belum ada
        if (Schema::hasColumn('b02_dm_pekerjaan_driver', 'is_jalan_dinas')) {
            Schema::table('b02_dm_pekerjaan_driver', function (Blueprint $table) {
                $table->dropColumn('is_jalan_dinas');
            });
        }

        // Tambah unique constraint: 1 laporan per absensi
        Schema::table('b02_dm_pekerjaan_driver', function (Blueprint $table) {
            $table->unique('id_kode_b01', 'unique_laporan_per_absensi');
        });
    }

    public function down(): void
    {
        Schema::table('b02_dm_pekerjaan_driver', function (Blueprint $table) {
            $table->dropUnique('unique_laporan_per_absensi');
            $table->string('id_kode_a03')->nullable();
            $table->string('id_kode_a04')->nullable();
            $table->text('ket_kegiatan')->nullable();
            $table->boolean('is_jalan_dinas')->default(false);

            $table->foreign('id_kode_a03')->references('id_kode')->on('a03_dm_kendaraan');
            $table->foreign('id_kode_a04')->references('id_kode')->on('a04_dm_layanan');
        });
    }
};
