<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('b06_dm_approval_tahap', function (Blueprint $table) {
            $table->id();
            $table->string('id_kode')->unique();
            $table->string('id_pengajuan'); // FK ke b05_dm_pengajuan_approval.id_kode

            $table->unsignedTinyInteger('urutan'); // 1=Driver, 2=General Affair, 3=Manajer Kesekretariatan
            $table->string('label_jabatan');
            $table->string('id_kode_user'); // user yang bertindak sebagai approver tahap ini

            // Kalau true, nominal (Upah Lembur/Upah Dinas & rincian perhitungan)
            // disembunyikan khusus untuk user approver tahap ini saat melihat/approve.
            $table->boolean('sembunyikan_nominal')->default(false);

            $table->string('status')->default('menunggu'); // menunggu / disetujui / ditolak
            $table->text('catatan')->nullable();

            // Kode unik TTE/barcode, ter-generate otomatis saat tahap ini disetujui.
            $table->string('kode_verifikasi')->nullable()->unique();
            $table->dateTime('waktu_aksi')->nullable();

            $table->timestamps();

            $table->foreign('id_pengajuan')->references('id_kode')->on('b05_dm_pengajuan_approval')->onDelete('cascade');
            $table->foreign('id_kode_user')->references('id_kode')->on('a01_dm_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('b06_dm_approval_tahap');
    }
};
