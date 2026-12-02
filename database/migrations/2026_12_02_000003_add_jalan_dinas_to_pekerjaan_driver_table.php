<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('b02_dm_pekerjaan_driver', function (Blueprint $table) {
            $table->boolean('is_jalan_dinas')->default(false)->after('ket_kegiatan');
        });
    }

    public function down(): void
    {
        Schema::table('b02_dm_pekerjaan_driver', function (Blueprint $table) {
            $table->dropColumn('is_jalan_dinas');
        });
    }
};
