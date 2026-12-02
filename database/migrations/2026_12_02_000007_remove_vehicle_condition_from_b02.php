<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('b02_dm_pekerjaan_driver', function (Blueprint $table) {
            $cols = [
                'km_awal_kend', 'km_akhir_kend',
                'bbm_awal', 'bbm_akhir',
                'saldo_awal_etoll', 'saldo_akhir_etoll',
                'saldo_kas_awal', 'saldo_kas_akhir',
                'kebersihan_awal_kend', 'kebersihan_akhir_kend',
                'foto_abs_msk_1', 'foto_abs_msk_2', 'foto_abs_msk_3',
                'foto_abs_plg_1', 'foto_abs_plg_2', 'foto_abs_plg_3',
            ];

            $existing = [];
            foreach ($cols as $col) {
                if (Schema::hasColumn('b02_dm_pekerjaan_driver', $col)) {
                    $existing[] = $col;
                }
            }

            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }

    public function down(): void
    {
        Schema::table('b02_dm_pekerjaan_driver', function (Blueprint $table) {
            $table->decimal('km_awal_kend',  10, 1)->nullable()->after('wktu_sel_keg');
            $table->decimal('km_akhir_kend', 10, 1)->nullable()->after('km_awal_kend');
            $table->tinyInteger('bbm_awal')->unsigned()->default(50)->after('km_akhir_kend');
            $table->tinyInteger('bbm_akhir')->unsigned()->default(50)->after('bbm_awal');
            $table->decimal('saldo_awal_etoll',  12, 2)->nullable()->after('bbm_akhir');
            $table->decimal('saldo_akhir_etoll', 12, 2)->nullable()->after('saldo_awal_etoll');
            $table->decimal('saldo_kas_awal',  12, 2)->nullable()->after('saldo_akhir_etoll');
            $table->decimal('saldo_kas_akhir', 12, 2)->nullable()->after('saldo_kas_awal');
            $table->string('kebersihan_awal_kend',  20)->nullable()->after('saldo_kas_akhir');
            $table->string('kebersihan_akhir_kend', 20)->nullable()->after('kebersihan_awal_kend');
            $table->string('foto_abs_msk_1')->nullable();
            $table->string('foto_abs_msk_2')->nullable();
            $table->string('foto_abs_msk_3')->nullable();
            $table->string('foto_abs_plg_1')->nullable();
            $table->string('foto_abs_plg_2')->nullable();
            $table->string('foto_abs_plg_3')->nullable();
        });
    }
};
