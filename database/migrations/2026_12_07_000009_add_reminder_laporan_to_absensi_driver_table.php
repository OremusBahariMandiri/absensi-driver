<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            // Dicatat sekali saat reminder "6 jam sebelum batas laporan" terkirim,
            // supaya scheduler yang jalan tiap beberapa menit tidak mengirim
            // email yang sama berulang-ulang selama jendela 6 jam tsb.
            $table->dateTime('wktu_reminder_laporan_terkirim')->nullable()->after('is_hari_libur_nasional');
        });
    }

    public function down(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->dropColumn('wktu_reminder_laporan_terkirim');
        });
    }
};
