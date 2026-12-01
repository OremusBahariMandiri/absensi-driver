<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('a03_dm_kendaraan', function (Blueprint $table) {
            // Type of fuel gauge display: 'digital' (bar) or 'jarum' (needle/analog)
            $table->enum('jenis_spedo', ['digital', 'jarum'])->default('digital')->after('merk_kend');
            // Tank capacity in liters
            $table->decimal('kapasitas_bbm', 8, 2)->default(50)->after('jenis_spedo');
        });
    }

    public function down(): void
    {
        Schema::table('a03_dm_kendaraan', function (Blueprint $table) {
            $table->dropColumn(['jenis_spedo', 'kapasitas_bbm']);
        });
    }
};
