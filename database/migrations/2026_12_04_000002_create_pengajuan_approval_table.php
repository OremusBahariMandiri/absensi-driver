<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('b05_dm_pengajuan_approval', function (Blueprint $table) {
            $table->id();
            $table->string('id_kode')->unique();
            $table->string('id_kode_a01'); // driver yang diajukan
            $table->date('periode_awal');
            $table->date('periode_akhir');

            // Snapshot data laporan (rows, summary, rincian lembur/jalan dinas) pada
            // saat pengajuan dibuat — supaya kalau data absensi/master lembur berubah
            // setelah pengajuan jalan, angka yang sedang di-approve tidak ikut berubah.
            $table->json('data_snapshot');

            // menunggu -> berjalan tahap demi tahap -> selesai (semua tahap acc)
            // atau ditolak (salah satu tahap menolak).
            $table->string('status')->default('berjalan');
            $table->unsignedTinyInteger('tahap_aktif')->default(1);

            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('id_kode_a01')->references('id_kode')->on('a01_dm_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('b05_dm_pengajuan_approval');
    }
};
