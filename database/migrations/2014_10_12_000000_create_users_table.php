<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('a01_dm_user', function (Blueprint $table) {
            $table->id();
            $table->string('id_kode')->unique();
            $table->string('nrk_kry')->nullable();
            $table->string('nama_kry');
            $table->string('departemen_kry')->nullable();
            $table->string('jabatan_kry')->nullable();
            $table->string('wilker_kry')->nullable();
            $table->string('password_kry');
            $table->string('role');
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('a01_dm_user');
    }
};