<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute Web PraroroBall
|--------------------------------------------------------------------------
|
| Berkas ini akan tumbuh banyak sampai Tahap 18. Supaya tetap terbaca, rute
| dikelompokkan menurut siapa yang boleh mengaksesnya, dan tiap kelompok
| diberi judul seperti di bawah.
|
| Untuk sekarang baru ada kelompok pertama: halaman yang boleh dilihat
| siapa saja, termasuk tamu yang belum mendaftar. Katalog memang sengaja
| terbuka — orang harus bisa melihat harga sebelum diminta membuat akun.
|
*/

/*
|--------------------------------------------------------------------------
| Terbuka untuk umum
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('beranda');

/*
| {serviceCategory} bukan nama sembarangan.
|
| Laravel mencocokkan nama parameter rute ini dengan nama variabel di method
| controller-nya (ServiceCategory $serviceCategory). Kalau keduanya cocok,
| Laravel otomatis mencari barisnya di database dan menyerahkan modelnya —
| ini yang disebut route model binding.
|
| Yang dicari pakai kolom apa? Kolom yang disebut getRouteKeyName() di Model
| ServiceCategory, yaitu 'slug'. Karena itu URL-nya /layanan/cetak-buku,
| bukan /layanan/1. Kalau slug-nya tidak ada, Laravel langsung memberi 404
| tanpa kita menulis satu baris pun pengecekan.
*/
Route::get('/layanan/{serviceCategory}', [HomeController::class, 'detail'])
    ->name('layanan.detail');

/*
|--------------------------------------------------------------------------
| Menyusul
|--------------------------------------------------------------------------
|
| Tahap 7  : /daftar, /masuk, /keluar
| Tahap 8  : /layanan/{slug}/hitung  (kalkulator estimasi)
| Tahap 10 : /keranjang, /pesanan
| Tahap 11 : /pesanan/{kode}/lacak
| Tahap 17 : grup /admin dengan middleware role:admin
|
*/
