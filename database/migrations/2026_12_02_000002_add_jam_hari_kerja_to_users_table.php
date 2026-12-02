<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('a01_dm_user', function (Blueprint $table) {
            $table->integer('jam_kerja')->nullable()->after('wilker_kry')->comment('Total jam kerja dalam menit');
            $table->string('hari_kerja_dari', 10)->nullable()->after('jam_kerja')->comment('Hari awal kerja, misal senin');
            $table->string('hari_kerja_sampai', 10)->nullable()->after('hari_kerja_dari')->comment('Hari akhir kerja, misal sabtu');
        });
    }

    public function down(): void
    {
        Schema::table('a01_dm_user', function (Blueprint $table) {
            $table->dropColumn(['jam_kerja', 'hari_kerja_dari', 'hari_kerja_sampai']);
        });
    }
};
