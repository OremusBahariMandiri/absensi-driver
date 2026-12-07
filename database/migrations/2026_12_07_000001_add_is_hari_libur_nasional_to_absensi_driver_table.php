<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Flag "Hari Libur Nasional" yang dicentang driver sendiri saat absen
     * masuk — dipakai supaya hari itu dihitung sebagai hari libur (lembur
     * penuh + upah jalan dinas versi libur) WALAUPUN hari itu bukan hari
     * libur mingguan biasa (mis. tanggal merah yang jatuh di hari kerja).
     */
    public function up(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->boolean('is_hari_libur_nasional')->default(false)->after('is_tambahan');
        });
    }

    public function down(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->dropColumn('is_hari_libur_nasional');
        });
    }
};
