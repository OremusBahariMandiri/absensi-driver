<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('b02_dm_pekerjaan_driver', function (Blueprint $table) {
            $table->id();
            $table->string('id_kode')->unique();
            $table->string('id_kode_b01');
            $table->string('id_kode_a03');
            $table->string('id_kode_a04');
            $table->text('ket_kegiatan')->nullable();
            $table->string('lok_mul_keg')->nullable();
            $table->string('lok_sel_keg')->nullable();
            $table->dateTime('wktu_mul_keg')->nullable();
            $table->dateTime('wktu_sel_keg')->nullable();
            $table->string('km_awal_kend')->nullable();
            $table->string('km_akhir_kend')->nullable();
            $table->string('bbm_awal')->nullable();
            $table->string('bbm_akhir')->nullable();
            $table->string('saldo_awal_etoll')->nullable();
            $table->string('saldo_akhir_etoll')->nullable();
            $table->string('saldo_kas_awal')->nullable();
            $table->string('saldo_kas_akhir')->nullable();
            $table->text('kebersihan_awal_kend')->nullable();
            $table->text('kebersihan_akhir_kend')->nullable();
            $table->text('catatan_awal_keg')->nullable();
            $table->text('catatan_akhir_keg')->nullable();
            $table->string('foto_abs_msk_1')->nullable();
            $table->string('foto_abs_msk_2')->nullable();
            $table->string('foto_abs_msk_3')->nullable();
            $table->string('foto_abs_plg_1')->nullable();
            $table->string('foto_abs_plg_2')->nullable();
            $table->string('foto_abs_plg_3')->nullable();
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamps();

            // Add foreign key constraints
            $table->foreign('id_kode_b01')->references('id_kode')->on('b01_dm_absensi_driver');
            $table->foreign('id_kode_a03')->references('id_kode')->on('a03_dm_kendaraan');
            $table->foreign('id_kode_a04')->references('id_kode')->on('a04_dm_layanan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('b02_dm_pekerjaan_driver');
    }
};
