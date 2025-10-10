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
        Schema::create('a03_dm_kendaraan', function (Blueprint $table) {
            $table->id();
            $table->string('id_kode')->unique();
            $table->string('nopol_kend');
            $table->string('jenis_kend');
            $table->string('merk_kend');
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
        Schema::dropIfExists('a03_dm_kendaraan');
    }
};