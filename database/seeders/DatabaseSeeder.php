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
        /*
         * CATATAN PERBAIKAN (Tahap 14-16)
         *
         * Sebelumnya ada DUA blok $this->call() di sini, dan UserSeeder serta
         * DiscountTierSeeder disebut di kedua-duanya. Keduanya jadi berjalan
         * dua kali setiap kali db:seed dipanggil.
         *
         * Akibatnya tidak terlihat karena kedua seeder itu memakai
         * updateOrCreate — jalan kedua cuma menimpa barisnya dengan nilai yang
         * sama. Jadi datanya benar, tapi waktu kerjanya dua kali lipat dan log
         * seeder menampilkan nama yang sama dua kali, yang membuat orang
         * mengira ada yang salah.
         *
         * Digabung jadi satu daftar.
         */
        DB::transaction(function () {
            $this->call([
                UserSeeder::class,
                DiscountTierSeeder::class,
                CatalogSeeder::class,

                /*
                 * Pesanan contoh untuk modul produksi, pengiriman, dan return.
                 *
                 * WAJIB terakhir — dia mencari pengguna dan kategori yang
                 * dibuat ketiga seeder di atasnya.
                 *
                 * Berbeda dari ketiga seeder lain, yang ini TIDAK memakai
                 * updateOrCreate: setiap kali dijalankan dia membuat sembilan
                 * pesanan BARU dengan kode baru. Jadi aman dipakai dengan
                 * migrate:fresh --seed, tapi db:seed berulang pada database
                 * yang sama akan menumpuk pesanan contoh.
                 *
                 * Hapus baris ini kalau database sudah berisi pesanan
                 * sungguhan.
                 */
                OrderDemoSeeder::class,
            ]);
        });
    }
}
