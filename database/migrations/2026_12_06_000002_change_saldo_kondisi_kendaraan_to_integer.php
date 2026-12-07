<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ubah kolom saldo (E-Toll & Kas) dari decimal(12,2) jadi bilangan bulat
     * (unsigned integer) — Rupiah tidak pakai sen/desimal, dan sebelumnya
     * nilai decimal mentah dari DB (mis. "200000.00") sempat membingungkan
     * saat dibaca ulang oleh form. Disimpan sebagai angka bulat polos saja.
     *
     * Pakai raw SQL (bukan Schema::table()->...->change()) karena project
     * ini tidak meng-install doctrine/dbal.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE b04_dm_kondisi_kendaraan
            MODIFY saldo_awal_etoll  BIGINT UNSIGNED NULL,
            MODIFY saldo_akhir_etoll BIGINT UNSIGNED NULL,
            MODIFY saldo_kas_awal    BIGINT UNSIGNED NULL,
            MODIFY saldo_kas_akhir   BIGINT UNSIGNED NULL
        ');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE b04_dm_kondisi_kendaraan
            MODIFY saldo_awal_etoll  DECIMAL(12,2) NULL,
            MODIFY saldo_akhir_etoll DECIMAL(12,2) NULL,
            MODIFY saldo_kas_awal    DECIMAL(12,2) NULL,
            MODIFY saldo_kas_akhir  DECIMAL(12,2) NULL
        ');
    }
};
