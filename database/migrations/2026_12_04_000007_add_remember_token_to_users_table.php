<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Kolom ini dibutuhkan oleh fitur "remember me" bawaan Laravel
     * (LoginController::attemptLogin() selalu login dengan remember=true),
     * tapi belum ada di migration awal tabel a01_dm_user — menyebabkan error
     * "Unknown column 'remember_token'" setiap kali login.
     */
    public function up(): void
    {
        Schema::table('a01_dm_user', function (Blueprint $table) {
            if (!Schema::hasColumn('a01_dm_user', 'remember_token')) {
                $table->rememberToken();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('a01_dm_user', function (Blueprint $table) {
            if (Schema::hasColumn('a01_dm_user', 'remember_token')) {
                $table->dropColumn('remember_token');
            }
        });
    }
};
