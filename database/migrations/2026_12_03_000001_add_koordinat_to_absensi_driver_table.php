<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Koordinat lokasi saat absen masuk & pulang, diambil otomatis dari
     * Geolocation API browser (tanpa pemberitahuan ke driver, diam-diam saja).
     */
    public function up(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->decimal('lat_mul_abs', 10, 7)->nullable()->after('wktu_mul_abs');
            $table->decimal('lng_mul_abs', 10, 7)->nullable()->after('lat_mul_abs');
            $table->decimal('lat_sel_abs', 10, 7)->nullable()->after('wktu_sel_abs');
            $table->decimal('lng_sel_abs', 10, 7)->nullable()->after('lat_sel_abs');
        });
    }

    public function down(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->dropColumn(['lat_mul_abs', 'lng_mul_abs', 'lat_sel_abs', 'lng_sel_abs']);
        });
    }
};
