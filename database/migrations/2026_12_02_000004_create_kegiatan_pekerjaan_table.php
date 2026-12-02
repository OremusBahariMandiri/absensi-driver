<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('b03_dm_kegiatan_pekerjaan', function (Blueprint $table) {
            $table->id();
            $table->string('id_kode')->unique();
            $table->string('id_kode_b02');          // FK → b02_dm_pekerjaan_driver.id_kode
            $table->string('id_kode_a03')->nullable(); // kendaraan (nullable untuk fleksibilitas)
            $table->string('id_kode_a04')->nullable(); // layanan
            $table->text('ket_kegiatan')->nullable();
            $table->boolean('is_jalan_dinas')->default(false);
            $table->integer('urutan')->default(1);
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamps();

            $table->index('id_kode_b02');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('b03_dm_kegiatan_pekerjaan');
    }
};
