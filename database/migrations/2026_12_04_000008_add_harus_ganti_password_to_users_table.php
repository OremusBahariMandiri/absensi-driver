<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Flag untuk memaksa user ganti password saat pertama kali login, dipakai
     * khusus untuk akun yang baru dibuat (atau direset passwordnya) oleh
     * superadmin — defaultnya false supaya user lama yang sudah ada tidak
     * tiba-tiba diminta ganti password.
     */
    public function up(): void
    {
        Schema::table('a01_dm_user', function (Blueprint $table) {
            $table->boolean('harus_ganti_password')->default(false)->after('password_kry');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('a01_dm_user', function (Blueprint $table) {
            $table->dropColumn('harus_ganti_password');
        });
    }
};
