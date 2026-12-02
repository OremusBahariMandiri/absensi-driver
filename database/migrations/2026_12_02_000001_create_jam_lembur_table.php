<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('a05_dm_jam_lembur', function (Blueprint $table) {
            $table->id();
            $table->string('id_kode', 20)->unique();
            $table->string('nama_lembur', 100);
            // per_jam | hari_libur | jalan_dinas
            $table->enum('jenis_lembur', ['per_jam', 'hari_libur', 'jalan_dinas'])->default('per_jam');
            // durasi range (menit) — hanya untuk per_jam
            $table->integer('durasi_dari')->nullable();
            $table->integer('durasi_sampai')->nullable();
            // hari berlaku: JSON array, e.g. ["senin","sabtu","minggu"]
            $table->json('hari_berlaku')->nullable();
            $table->decimal('nominal', 15, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->string('created_by', 20)->nullable();
            $table->string('updated_by', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('a05_dm_jam_lembur');
    }
};
