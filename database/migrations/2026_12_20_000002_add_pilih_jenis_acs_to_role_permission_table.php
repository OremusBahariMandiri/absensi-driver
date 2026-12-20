<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Izin khusus "Pemilihan Jenis" — hanya relevan untuk menu "Presensi
     * Bulanan" (menu_kode = presensi-bulanan): mengatur siapa yang boleh
     * mencentang/memilih basis perhitungan (Absensi vs Kegiatan) per hari
     * di halaman tersebut. Dipisah dari "Ubah" supaya bisa diberikan ke
     * role yang TIDAK punya akses "Ubah" ke menu Absensi Driver, atau
     * sebaliknya ditahan dari role yang punya akses "Ubah" tapi tidak boleh
     * mengubah basis perhitungan.
     */
    public function up(): void
    {
        Schema::table('m03_dm_role_permission', function (Blueprint $table) {
            $table->boolean('pilih_jenis_acs')->default(false)->after('download_acs');
        });
    }

    public function down(): void
    {
        Schema::table('m03_dm_role_permission', function (Blueprint $table) {
            $table->dropColumn('pilih_jenis_acs');
        });
    }
};
