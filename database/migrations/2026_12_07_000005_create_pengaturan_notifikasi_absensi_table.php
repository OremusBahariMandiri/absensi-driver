<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master pengaturan notifikasi email otomatis untuk driver yang sudah
     * check-in tapi belum check-out. Hanya 1 baris yang dipakai (singleton,
     * sama seperti a06_dm_pengaturan_smtp).
     */
    public function up(): void
    {
        Schema::create('a07_dm_pengaturan_notifikasi_absensi', function (Blueprint $table) {
            $table->id();
            $table->string('id_kode', 20)->unique();

            // Notifikasi Check-out — trigger-nya: ada absensi yang sudah
            // check-in tapi wktu_sel_abs masih kosong pada jam ini.
            $table->boolean('checkout_aktif')->default(false);
            $table->time('checkout_peringatan_1')->nullable();
            $table->time('checkout_peringatan_2')->nullable();

            $table->string('created_by', 20)->nullable();
            $table->string('updated_by', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('a07_dm_pengaturan_notifikasi_absensi');
    }
};
