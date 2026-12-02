<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('b04_dm_kondisi_kendaraan', function (Blueprint $table) {
            $table->id();
            $table->string('id_kode', 20)->unique();

            $table->string('id_kode_b02', 20);
            $table->foreign('id_kode_b02')
                  ->references('id_kode')
                  ->on('b02_dm_pekerjaan_driver')
                  ->onDelete('cascade');

            $table->string('id_kode_a03', 20);
            $table->foreign('id_kode_a03')
                  ->references('id_kode')
                  ->on('a03_dm_kendaraan')
                  ->onDelete('restrict');

            $table->unique(['id_kode_b02', 'id_kode_a03'], 'unique_kendaraan_per_laporan');

            $table->decimal('km_awal',  10, 1)->nullable();
            $table->decimal('km_akhir', 10, 1)->nullable();
            $table->tinyInteger('bbm_awal')->unsigned()->default(50);
            $table->tinyInteger('bbm_akhir')->unsigned()->default(50);
            $table->decimal('saldo_awal_etoll',  12, 2)->nullable();
            $table->decimal('saldo_akhir_etoll', 12, 2)->nullable();
            $table->decimal('saldo_kas_awal',  12, 2)->nullable();
            $table->decimal('saldo_kas_akhir', 12, 2)->nullable();
            $table->string('kebersihan_awal',  20)->nullable();
            $table->string('kebersihan_akhir', 20)->nullable();
            $table->text('catatan_awal')->nullable();
            $table->text('catatan_akhir')->nullable();
            $table->string('foto_msk_1')->nullable();
            $table->string('foto_msk_2')->nullable();
            $table->string('foto_msk_3')->nullable();
            $table->string('foto_plg_1')->nullable();
            $table->string('foto_plg_2')->nullable();
            $table->string('foto_plg_3')->nullable();
            $table->string('created_by', 20)->nullable();
            $table->string('updated_by', 20)->nullable();
            $table->timestamps();

            $table->index('id_kode_b02');
            $table->index('id_kode_a03');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('b04_dm_kondisi_kendaraan');
    }
};
