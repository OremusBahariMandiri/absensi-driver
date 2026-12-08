<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hash (sha1) dari foto selfie ASLI (sebelum ditempeli watermark), dipakai
     * untuk mendeteksi kalau driver mencoba memakai ulang file foto yang
     * persis sama (mis. screenshot lama dikirim ulang lewat request manual,
     * bukan benar2 ambil foto baru dari kamera tiap kali absen).
     */
    public function up(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->string('foto_mul_abs_hash', 40)->nullable()->after('foto_mul_abs')->index();
            $table->string('foto_sel_abs_hash', 40)->nullable()->after('foto_sel_abs')->index();
        });
    }

    public function down(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->dropColumn(['foto_mul_abs_hash', 'foto_sel_abs_hash']);
        });
    }
};
