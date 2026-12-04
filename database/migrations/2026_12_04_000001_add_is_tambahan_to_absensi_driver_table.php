<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penanda "Absensi Tambahan": sesi absensi ekstra yang dibuat driver di
     * hari yang sama SETELAH dia sudah absen pulang (checkout), dipakai saat
     * ternyata muncul orderan pekerjaan tambahan setelah checkout. Berbeda
     * dari absensi normal, sesi ini tidak kena aturan "1x checkin per hari".
     */
    public function up(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->boolean('is_tambahan')->default(false)->after('wktu_sel_abs');
        });
    }

    public function down(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->dropColumn('is_tambahan');
        });
    }
};
