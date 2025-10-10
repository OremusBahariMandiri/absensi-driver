<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user
        User::create([
            'id_kode' => 'USR001',
            'nrk_kry' => '1234567890',
            'nama_kry' => 'Admin',
            'departemen_kry' => 'Admin',
            'jabatan_kry' => 'Admin',
            'wilker_kry' => 'Surabaya',
            'password_kry' => Hash::make('qlogic'),
            'role' => 'superadmin',
            'created_by' => 'system',
            'updated_by' => 'system',
        ]);

        User::create([
            'id_kode' => 'USR002',
            'nrk_kry' => 'DRV001',
            'nama_kry' => 'Driver 1',
            'departemen_kry' => 'Transport',
            'jabatan_kry' => 'Driver',
            'wilker_kry' => 'Jakarta',
            'password_kry' => Hash::make('11223344'),
            'role' => 'driver',
            'created_by' => 'USR001',
            'updated_by' => 'USR001',
        ]);

        User::create([
            'id_kode' => 'USR003',
            'nrk_kry' => 'DRV002',
            'nama_kry' => 'Admin',
            'departemen_kry' => 'Admin',
            'jabatan_kry' => 'Admin',
            'wilker_kry' => 'Admin',
            'password_kry' => Hash::make('11223344'),
            'role' => 'admin',
            'created_by' => 'USR001',
            'updated_by' => 'USR001',
        ]);
    }
}