<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Flag "Jalan Dinas" level-absensi, dipakai di form input manual (rekap
     * absensi lama) supaya admin/role elevated bisa langsung menandai hari
     * itu sebagai jalan dinas tanpa harus membuat data pekerjaan/kegiatan
     * terpisah. Dipakai sebagai tambahan (OR) terhadap deteksi jalan dinas
     * dari kegiatan pekerjaan saat perhitungan laporan bulanan, mirip pola
     * is_hari_libur_nasional.
     */
    public function up(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->boolean('is_jalan_dinas')->default(false)->after('is_hari_libur_nasional');
        });
    }

    public function down(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->dropColumn('is_jalan_dinas');
        });
    }
};
