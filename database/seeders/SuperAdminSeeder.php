<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    /**
     * Seeder khusus untuk membuat satu akun superadmin dummy.
     * Aman dijalankan berkali-kali (termasuk di production) karena
     * pakai updateOrCreate berdasarkan id_kode, tidak akan duplikat.
     *
     * Jalankan dengan:
     *   php artisan db:seed --class=SuperAdminSeeder
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['id_kode' => 'SADM001'],
            [
                'nrk_kry'          => 'SADM0001',
                'nama_kry'         => 'Super Admin',
                'departemen_kry'   => 'Admin',
                'jabatan_kry'      => 'Super Administrator',
                'wilker_kry'       => 'Pusat',
                // Jangan Hash::make() di sini — model User sudah otomatis
                // meng-hash lewat mutator setPasswordKryAttribute().
                'password_kry'     => 'SuperAdmin#2026',
                'role'             => 'superadmin',
                'created_by'       => 'system',
                'updated_by'       => 'system',
            ]
        );

        $this->command?->info('Superadmin dummy siap: id_kode=SADM001 / password=SuperAdmin#2026');
    }
}
