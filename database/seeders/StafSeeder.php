<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun admin dan operator.
 *
 * Kedua peran ini tidak bisa mendaftar sendiri lewat /register, jadi
 * akunnya dibuat di sini. updateOrCreate dipakai supaya seeder aman
 * dijalankan berulang kali tanpa menduplikasi baris.
 */
class StafSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@prabookwo.test'],
            [
                'name' => 'Administrator',
                'password' => 'password',
                'role' => User::ROLE_ADMIN,
            ],
        );

        User::updateOrCreate(
            ['email' => 'operator@prabookwo.test'],
            [
                'name' => 'Operator Produksi',
                'password' => 'password',
                'role' => User::ROLE_OPERATOR,
            ],
        );
    }
}
