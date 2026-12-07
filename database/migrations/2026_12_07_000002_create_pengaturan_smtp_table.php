<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master pengaturan SMTP untuk pengiriman email keluar (notifikasi
     * otomatis ke email pengguna, dll). Dibuat sebagai 1 baris yang bisa
     * diubah superadmin lewat halaman "Pengaturan SMTP", supaya kredensial
     * tidak perlu disimpan/diubah lewat file .env di server.
     */
    public function up(): void
    {
        Schema::create('a06_dm_pengaturan_smtp', function (Blueprint $table) {
            $table->id();
            $table->string('id_kode', 20)->unique();

            $table->string('smtp_host', 150)->nullable();
            $table->unsignedInteger('smtp_port')->nullable();
            // tls | ssl | null (tanpa enkripsi)
            $table->string('smtp_enkripsi', 10)->nullable();
            $table->string('smtp_username', 150)->nullable();
            $table->text('smtp_password')->nullable(); // dienkripsi (cast 'encrypted')
            $table->string('email_pengirim', 150)->nullable();
            $table->string('nama_pengirim', 100)->nullable();
            $table->boolean('aktif')->default(true);

            $table->string('created_by', 20)->nullable();
            $table->string('updated_by', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('a06_dm_pengaturan_smtp');
    }
};
