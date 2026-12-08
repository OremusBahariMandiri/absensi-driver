<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Foto selfie wajib yang diambil driver langsung dari kamera saat absen
     * berangkat (check-in). Foto ini sudah ditempeli watermark verifikasi
     * aplikasi + timestamp akurat (waktu server) sebelum disimpan, lihat
     * AbsensiDriverController::simpanSelfieDenganWatermark().
     */
    public function up(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->string('foto_mul_abs')->nullable()->after('lng_mul_abs');
        });
    }

    public function down(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->dropColumn('foto_mul_abs');
        });
    }
};
