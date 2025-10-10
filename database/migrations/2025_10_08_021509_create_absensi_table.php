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
        Schema::create('b01_dm_absensi_driver', function (Blueprint $table) {
            $table->id();
            $table->string('id_kode')->unique();
            $table->string('id_kode_a01');
            $table->dateTime('wktu_mul_abs')->nullable();
            $table->dateTime('wktu_sel_abs')->nullable();
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamps();

            // Add foreign key constraints
            $table->foreign('id_kode_a01')->references('id_kode')->on('a01_dm_user');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('b01_dm_absensi_driver');
    }
};
