<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('a03_dm_kendaraan', function (Blueprint $table) {
            // Jumlah digit odometer kendaraan ini (contoh: 6 artinya 000000-999999).
            // Dipakai untuk validasi input KM awal/akhir saat selesaikan laporan,
            // supaya driver tidak salah ketik jumlah digit odometer.
            $table->unsignedTinyInteger('digit_odometer')->nullable()->after('kapasitas_bbm');
        });
    }

    public function down(): void
    {
        Schema::table('a03_dm_kendaraan', function (Blueprint $table) {
            $table->dropColumn('digit_odometer');
        });
    }
};
