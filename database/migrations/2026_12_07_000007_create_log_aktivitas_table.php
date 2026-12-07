<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel log aktivitas (audit trail) — mencatat login/logout dan
     * seluruh CRUD (create/update/delete) yang terjadi di aplikasi.
     * Dicatat otomatis lewat event Eloquent & event Auth (lihat
     * AppServiceProvider::boot() dan App\Services\ActivityLogger).
     */
    public function up(): void
    {
        Schema::create('a08_dm_log_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->string('id_kode')->unique();

            // Pelaku aktivitas. Dibiarkan nullable + simpan snapshot nama/NRK,
            // supaya log tetap terbaca walau akun user itu kemudian dihapus.
            $table->string('id_kode_a01')->nullable();
            $table->string('user_nrk')->nullable();
            $table->string('user_nama')->nullable();

            // Jenis aktivitas: login, logout, login_gagal, create, update, delete
            $table->string('aktivitas', 30);

            // Modul/menu & entitas yang terdampak (mis. "pengguna", "kendaraan")
            $table->string('modul')->nullable();
            $table->string('model')->nullable();      // nama class model, mis. App\Models\User
            $table->string('id_data')->nullable();    // primary key data yang diubah

            $table->text('deskripsi')->nullable();

            // Snapshot data sebelum & sesudah perubahan (JSON), untuk CRUD.
            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();

            $table->string('ip_address', 64)->nullable();
            $table->string('user_agent')->nullable();

            $table->timestamp('created_at')->nullable();

            $table->index(['aktivitas']);
            $table->index(['id_kode_a01']);
            $table->index(['modul']);
            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('a08_dm_log_aktivitas');
    }
};
