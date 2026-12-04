<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Lima akun demo, satu untuk tiap peran yang perlu diperagakan.
 *
 * Semuanya berpassword "password". Itu aman di sini karena APP_ENV=local;
 * jangan pernah menjalankan seeder ini di server sungguhan.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            // nama,             email,                      peran,                telepon,        alamat
            ['Administrator',  'admin@praroroball.test',    User::ROLE_ADMIN,    '081200000001', 'Jl. Percetakan Negara No. 1, Jakarta Pusat'],
            ['Bagas Pratama',  'operator@praroroball.test', User::ROLE_OPERATOR, '081200000002', null],
            ['Dewi Larasati',  'dewi@mail.test',            User::ROLE_CUSTOMER, '081234567890', 'Jl. Melati No. 12, Kotagede, Yogyakarta'],
            ['Nyala Kusuma',   'nyala@mail.test',           User::ROLE_CUSTOMER, '081298765432', 'Perum Griya Asri Blok C2 No. 9, Surabaya'],
            ['Rangga Saputra', 'rangga@mail.test',          User::ROLE_CUSTOMER, '081355512345', 'Jl. Anggrek No. 7, Cimahi, Bandung'],
        ];

        foreach ($akun as [$nama, $email, $peran, $telepon, $alamat]) {
            /*
             * updateOrCreate, bukan create.
             *
             * Argumen pertama adalah kunci pencarian, argumen kedua isinya.
             * Kalau barisnya sudah ada, dia diperbarui; kalau belum, dibuat.
             *
             * Akibatnya seeder ini aman dijalankan berulang kali tanpa
             * menghasilkan lima Administrator. Bandingkan dengan create(),
             * yang akan langsung gagal karena email-nya unique.
             *
             * Catatan: password ditulis apa adanya, tanpa Hash::make. Cast
             * 'hashed' di Model User yang meng-hash-nya. Lihat Tahap 3B.
             */
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name'     => $nama,
                    'password' => 'password',
                    'role'     => $peran,
                    'phone'    => $telepon,
                    'address'  => $alamat,
                ]
            );
        }
    }
}
