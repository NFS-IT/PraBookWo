<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\MyOrderController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;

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
| Hanya untuk tamu — yang belum masuk
|--------------------------------------------------------------------------
|
| Middleware 'guest' melempar pengguna yang SUDAH masuk ke beranda. Tanpa
| itu, orang yang sudah login masih bisa membuka /masuk dan melihat
| formulir yang tidak ada gunanya lagi.
|
| 'guest' dan 'auth' adalah alias bawaan Laravel — tidak perlu didaftarkan.
| Yang perlu kita daftarkan sendiri cuma 'role', di Tahap 7B.
|
*/

Route::middleware('guest')->group(function () {

    Route::get('/daftar', [RegisterController::class, 'tampilkan'])->name('daftar');
    Route::post('/daftar', [RegisterController::class, 'simpan']);

    Route::get('/masuk', [LoginController::class, 'tampilkan'])->name('masuk');

    /*
     * throttle:6,1 artinya maksimal 6 percobaan per menit dari satu alamat IP.
     *
     * Tanpa itu, program sederhana bisa mencoba ribuan kata sandi per menit
     * sampai salah satunya tembus. Enam percobaan cukup longgar untuk orang
     * yang benar-benar lupa, tapi membuat tebak-menebak otomatis jadi tidak
     * ada artinya.
     *
     * Hanya dipasang di POST. Membuka halamannya berkali-kali tidak apa-apa;
     * yang dibatasi adalah MENCOBA masuk.
     */
    Route::post('/masuk', [LoginController::class, 'masuk'])
        ->middleware('throttle:6,1');
});

/*
|--------------------------------------------------------------------------
| Hanya untuk yang sudah masuk
|--------------------------------------------------------------------------
*/

/*
 * Keluar memakai POST, bukan GET.
 *
 * Kalau GET, cukup menaruh <img src="/keluar"> di situs mana pun dan setiap
 * pengguna PraroroBall yang membukanya langsung terlempar keluar. POST
 * mewajibkan token CSRF, yang hanya dimiliki halaman kita sendiri.
 *
 * Itu sebabnya tombol Keluar di navigasi berupa <form>, bukan <a>.
 */
Route::post('/keluar', [LoginController::class, 'keluar'])
    ->middleware('auth')
    ->name('keluar');

/*
|--------------------------------------------------------------------------
| Panel pengelola — admin dan operator
|--------------------------------------------------------------------------
|
| Tiga method berantai di sini, dan ketiganya menghemat pengulangan:
|
|   middleware()  dipasang ke SEMUA rute di dalam grup. Tahap 17 akan
|                 menambah belasan rute di sini, dan tidak satu pun perlu
|                 menulis penjagaannya sendiri.
|
|   prefix()      menambahkan /panel di depan setiap alamat. Rute '/' di
|                 dalamnya berarti /panel.
|
|   name()        menambahkan "panel." di depan setiap nama. Nama 'beranda'
|                 di dalamnya menjadi 'panel.beranda' — berbeda dari
|                 'beranda' milik halaman depan, jadi tidak bertabrakan.
|                 Titik di akhir memang disengaja.
|
| URUTAN MIDDLEWARE PENTING. 'auth' lebih dulu, baru 'role'. Kalau dibalik,
| RoleMiddleware menerima tamu yang belum masuk dan harus menanganinya
| sendiri. Dengan urutan ini, 'auth' sudah menyaring lebih dulu dan 'role'
| selalu bekerja dengan pengguna yang pasti ada.
|
*/


Route::middleware(['auth', 'role:admin,operator'])
    ->prefix('panel')
    ->name('panel.')
    ->group(function () {

        Route::get('/', [DashboardController::class, 'index'])
            ->name('beranda');

        // Khusus Admin: pengelolaan pesanan dan pembayaran.
        Route::middleware('role:admin')
            ->prefix('pesanan')
            ->name('pesanan.')
            ->group(function () {

                Route::get('/', [AdminOrderController::class, 'index'])
                    ->name('index');

                Route::get('/{order}', [AdminOrderController::class, 'show'])
                    ->name('show');

                Route::post('/{order}/konfirmasi', [AdminOrderController::class, 'konfirmasi'])
                    ->name('konfirmasi');

                Route::post('/pembayaran/{payment}/verifikasi', [AdminOrderController::class, 'verifikasi'])
                    ->name('pembayaran.verifikasi');

                Route::post('/pembayaran/{payment}/tolak', [AdminOrderController::class, 'tolak'])
                    ->name('pembayaran.tolak');
            });
    });


/*
|--------------------------------------------------------------------------
| Menyusul
|--------------------------------------------------------------------------
|
| Tahap 8  : /layanan/{slug}/hitung  (kalkulator estimasi)
| Tahap 10 : /keranjang, /pesanan
| Tahap 11 : /pesanan/{kode}/lacak
| Tahap 17 : panel admin lengkap
|
*/
Route::middleware('auth')->group(function () {
    Route::get('/keranjang', [OrderController::class, 'keranjang'])
        ->name('pesanan.keranjang');

    Route::post('/layanan/{serviceCategory}/pesan', [OrderController::class, 'simpanItem'])
        ->name('pesanan.item.store');

    // Checkout keranjang.
    Route::post('/keranjang/checkout', [OrderController::class, 'checkout'])
        ->name('pesanan.checkout');
    // Konsultasi pelanggan.
Route::get('/konsultasi', [ConsultationController::class, 'index'])
    ->name('konsultasi.index');

Route::get('/konsultasi/buat', [ConsultationController::class, 'create'])
    ->name('konsultasi.create');

Route::post('/konsultasi', [ConsultationController::class, 'store'])
    ->name('konsultasi.store');

Route::get('/konsultasi/{consultation}', [ConsultationController::class, 'show'])
    ->name('konsultasi.show');

Route::post('/konsultasi/{consultation}/pesan', [ConsultationController::class, 'sendMessage'])
    ->name('konsultasi.message.store');
    // Pembayaran pelanggan.
Route::get('/pesanan/{order}/pembayaran', [PaymentController::class, 'show'])
    ->name('pembayaran.show');

Route::post('/pesanan/{order}/pembayaran', [PaymentController::class, 'store'])
    ->name('pembayaran.store');
    // Riwayat pesanan pelanggan.
Route::get('/pesanan-saya', [MyOrderController::class, 'index'])
    ->name('pesanan.index');
    // Detail pesanan pelanggan.
Route::get('/pesanan-saya/{order}', [MyOrderController::class, 'show'])
    ->name('pesanan.show');
});
