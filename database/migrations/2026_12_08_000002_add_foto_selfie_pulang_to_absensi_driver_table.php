<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Foto selfie wajib saat absen pulang (check-out), sama seperti
     * foto_mul_abs untuk absen berangkat — ditempeli watermark verifikasi
     * aplikasi + timestamp akurat waktu server sebelum disimpan.
     */
    public function up(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->string('foto_sel_abs')->nullable()->after('lng_sel_abs');
        });
    }

    public function down(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->dropColumn('foto_sel_abs');
        });
    }
};
