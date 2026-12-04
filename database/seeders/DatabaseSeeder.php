<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Pintu masuk seluruh seeder. Dijalankan oleh:
 *
 *     php artisan db:seed
 *     php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /*
         * Seluruh proses dibungkus satu transaksi.
         *
         * Alasannya: kalau seeder ketiga gagal di tengah jalan, dua seeder
         * sebelumnya ikut dibatalkan. Tanpa ini, database tertinggal dalam
         * keadaan setengah terisi — ada pengguna, ada tangga diskon, tapi
         * katalognya cuma separuh. Keadaan setengah itu lebih menyusahkan
         * daripada database kosong, karena updateOrCreate pada percobaan
         * berikutnya akan menambal di atas data yang tidak jelas asalnya.
         *
         * Semua atau tidak sama sekali.
         */
        DB::transaction(function () {
            $this->call([
                UserSeeder::class,
                DiscountTierSeeder::class,
            ]);

            $this->call([
                UserSeeder::class,
                DiscountTierSeeder::class,
                CatalogSeeder::class,
            ]);
        });
    }
}
