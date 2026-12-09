<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dulu hanya ada 1 reminder laporan pekerjaan (tetap H-6 jam, tidak bisa
     * diatur), dicatat di kolom "wktu_reminder_laporan_terkirim". Sekarang
     * ada 2x reminder independen (default H-24 jam & H-6 jam, jam-nya bisa
     * diatur admin di menu Pengaturan Notifikasi Absensi — lihat
     * IngatkanLaporanPekerjaan), jadi perlu 2 kolom penanda terpisah supaya
     * masing-masing reminder cuma terkirim sekali.
     */
    public function up(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->dateTime('wktu_reminder_laporan_1_terkirim')->nullable()->after('wktu_reminder_laporan_terkirim');
            $table->dateTime('wktu_reminder_laporan_2_terkirim')->nullable()->after('wktu_reminder_laporan_1_terkirim');
        });

        // Data lama: kolom "wktu_reminder_laporan_terkirim" dulu menandai
        // reminder H-6 jam (satu-satunya reminder yang ada) sudah terkirim —
        // migrasikan ke kolom reminder ke-2 (H-6 jam yang sekarang) supaya
        // driver yang sudah pernah dapat reminder tidak dapat reminder
        // "baru" yang sebenarnya duplikat.
        DB::table('b01_dm_absensi_driver')
            ->whereNotNull('wktu_reminder_laporan_terkirim')
            ->update(['wktu_reminder_laporan_2_terkirim' => DB::raw('wktu_reminder_laporan_terkirim')]);
    }

    public function down(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->dropColumn(['wktu_reminder_laporan_1_terkirim', 'wktu_reminder_laporan_2_terkirim']);
        });
    }
};
