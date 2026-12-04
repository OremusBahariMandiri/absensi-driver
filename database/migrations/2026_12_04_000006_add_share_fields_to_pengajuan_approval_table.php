<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Field untuk fitur "Bagikan Laporan" — link publik (tanpa login) yang
     * dilindungi kode akses, dipakai supaya atasan/pihak luar bisa melihat
     * laporan approval yang sudah selesai tanpa perlu akun di sistem.
     */
    public function up(): void
    {
        Schema::table('b05_dm_pengajuan_approval', function (Blueprint $table) {
            $table->string('share_token')->nullable()->unique()->after('data_snapshot');
            $table->string('share_kode_akses', 10)->nullable()->after('share_token');
        });
    }

    public function down(): void
    {
        Schema::table('b05_dm_pengajuan_approval', function (Blueprint $table) {
            $table->dropColumn(['share_token', 'share_kode_akses']);
        });
    }
};
