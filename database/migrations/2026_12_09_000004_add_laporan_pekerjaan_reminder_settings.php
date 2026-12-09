<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah pengaturan untuk reminder "Laporan Pekerjaan Belum Selesai" —
     * sebelumnya hardcode (selalu aktif, selalu H-6 jam). Sekarang admin
     * bisa matikan/nyalakan dan atur sendiri jam H-berapa untuk 2x
     * reminder-nya (default 24 jam & 6 jam sebelum batas waktu), sama
     * seperti pola "Notifikasi Check-out" yang sudah ada.
     */
    public function up(): void
    {
        Schema::table('a07_dm_pengaturan_notifikasi_absensi', function (Blueprint $table) {
            $table->boolean('laporan_aktif')->default(true)->after('checkout_peringatan_2');
            $table->unsignedInteger('laporan_peringatan_1_jam')->default(24)->after('laporan_aktif');
            $table->unsignedInteger('laporan_peringatan_2_jam')->default(6)->after('laporan_peringatan_1_jam');
        });
    }

    public function down(): void
    {
        Schema::table('a07_dm_pengaturan_notifikasi_absensi', function (Blueprint $table) {
            $table->dropColumn(['laporan_aktif', 'laporan_peringatan_1_jam', 'laporan_peringatan_2_jam']);
        });
    }
};
