<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Checklist "basis perhitungan" per hari di laporan Presensi Bulanan —
     * admin/HRD (sesuai hak akses RBAC menu "Absensi Driver" operasi "ubah")
     * memilih salah satu dari "Absensi" (jam check-in/check-out) atau
     * "Kegiatan" (jam mulai/selesai pekerjaan) sebagai basis resmi yang
     * dipakai untuk Jam Efektif/Jam Lembur/Upah Lembur hari itu di
     * total/rekap bulanan (Presensi Bulanan & Upah Presensi Bulanan).
     *
     * Disimpan di sesi absensi NORMAL hari itu (bukan sesi tambahan), karena
     * satu baris laporan = satu hari = satu sesi normal. Nullable & dibiarkan
     * kosong secara default (data lama) — kalau kosong, sistem tetap memakai
     * basis "Kegiatan" seperti perilaku sebelum fitur ini ada.
     */
    public function up(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->enum('basis_perhitungan', ['absensi', 'kegiatan'])
                ->nullable()
                ->after('is_hari_libur_nasional');
        });
    }

    public function down(): void
    {
        Schema::table('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->dropColumn('basis_perhitungan');
        });
    }
};
