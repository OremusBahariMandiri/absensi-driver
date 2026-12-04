<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nama/judul pengajuan (opsional) supaya tiap pengajuan approval gampang
     * dibedakan di daftar, terutama kalau 1 driver punya lebih dari 1
     * pengajuan (mis. beberapa periode yang tumpang tindih).
     */
    public function up(): void
    {
        Schema::table('b05_dm_pengajuan_approval', function (Blueprint $table) {
            $table->string('nama_pengajuan')->nullable()->after('id_kode_a01');
        });
    }

    public function down(): void
    {
        Schema::table('b05_dm_pengajuan_approval', function (Blueprint $table) {
            $table->dropColumn('nama_pengajuan');
        });
    }
};
