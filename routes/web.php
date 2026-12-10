
<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\HomeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;

use App\Http\Controllers\OrderController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\MyOrderController;
use App\Http\Controllers\ReturnRequestController;

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductionController;
use App\Http\Controllers\Admin\ShipmentController;
use App\Http\Controllers\Admin\ReturnController;
use App\Http\Controllers\Admin\ConsultationController as AdminConsultationController;

/*
|--------------------------------------------------------------------------
| Halaman Umum
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])
    ->name('beranda');

Route::get('/layanan/{serviceCategory}', [HomeController::class, 'detail'])
    ->name('layanan.detail');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/daftar', [RegisterController::class, 'tampilkan'])
        ->name('daftar');

    Route::post('/daftar', [RegisterController::class, 'simpan']);

    Route::get('/masuk', [LoginController::class, 'tampilkan'])
        ->name('masuk');

    Route::post('/masuk', [LoginController::class, 'masuk'])
        ->middleware('throttle:6,1');
});

Route::post('/keluar', [LoginController::class, 'keluar'])
    ->middleware('auth')
    ->name('keluar');

/*
|--------------------------------------------------------------------------
| Panel Admin dan Operator
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin,operator'])
    ->prefix('panel')
    ->name('panel.')
    ->group(function () {

        Route::get('/', [DashboardController::class, 'index'])
            ->name('beranda');

        /*
        |--------------------------------------------------------------------------
        | Konsultasi - Admin dan Operator
        |--------------------------------------------------------------------------
        */

        Route::prefix('konsultasi')
            ->name('konsultasi.')
            ->group(function () {

                Route::get('/', [AdminConsultationController::class, 'index'])
                    ->name('index');

                Route::get('/{consultation}', [AdminConsultationController::class, 'show'])
                    ->name('show');

                Route::post('/{consultation}/pesan', [AdminConsultationController::class, 'sendMessage'])
                    ->name('message.store');

                Route::post('/{consultation}/selesai', [AdminConsultationController::class, 'selesai'])
                    ->name('selesai');
            });

        /*
        |--------------------------------------------------------------------------
        | Pesanan dan Pembayaran - Khusus Admin
        |--------------------------------------------------------------------------
        */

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

        /*
        |--------------------------------------------------------------------------
        | Produksi - Admin dan Operator
        |--------------------------------------------------------------------------
        */

        Route::prefix('produksi')
            ->name('produksi.')
            ->group(function () {

                Route::get('/', [ProductionController::class, 'index'])
                    ->name('index');

                Route::get('/{order}', [ProductionController::class, 'show'])
                    ->name('show');

                Route::post('/tahap/{productionStage}/mulai', [ProductionController::class, 'mulaiTahap'])
                    ->name('tahap.mulai');

                Route::post('/tahap/{productionStage}/selesai', [ProductionController::class, 'selesaikanTahap'])
                    ->name('tahap.selesai');

                Route::post('/tahap/{productionStage}/catatan', [ProductionController::class, 'catatTahap'])
                    ->name('tahap.catatan');
            });

        /*
        |--------------------------------------------------------------------------
        | Pengiriman - Admin dan Operator
        |--------------------------------------------------------------------------
        */

        Route::prefix('pengiriman')
            ->name('pengiriman.')
            ->group(function () {

                Route::get('/', [ShipmentController::class, 'index'])
                    ->name('index');

                Route::get('/invoice/{shipment}', [ShipmentController::class, 'invoice'])
                    ->name('invoice');

                Route::get('/{order}/buat', [ShipmentController::class, 'buat'])
                    ->name('buat');

                Route::post('/{order}', [ShipmentController::class, 'simpan'])
                    ->name('simpan');

                Route::post('/{shipment}/kirim', [ShipmentController::class, 'kirim'])
                    ->name('kirim');

                Route::post('/{shipment}/diterima', [ShipmentController::class, 'diterima'])
                    ->name('diterima');
            });

        /*
        |--------------------------------------------------------------------------
        | Retur - Admin dan Operator
        |--------------------------------------------------------------------------
        */

        Route::prefix('retur')
            ->name('retur.')
            ->group(function () {

                Route::get('/', [ReturnController::class, 'index'])
                    ->name('index');

                Route::get('/{orderReturn}', [ReturnController::class, 'tinjau'])
                    ->name('tinjau');

                Route::post('/{orderReturn}/putusan', [ReturnController::class, 'putuskan'])
                    ->name('putuskan');

                Route::post('/{orderReturn}/selesai', [ReturnController::class, 'selesai'])
                    ->name('selesai');
            });
    });

/*
|--------------------------------------------------------------------------
| Fitur Pelanggan
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    // Keranjang dan pemesanan.
    Route::get('/keranjang', [OrderController::class, 'keranjang'])
        ->name('pesanan.keranjang');

    Route::post('/layanan/{serviceCategory}/pesan', [OrderController::class, 'simpanItem'])
        ->name('pesanan.item.store');

    Route::post('/keranjang/checkout', [OrderController::class, 'checkout'])
        ->name('pesanan.checkout');

    /*
    |--------------------------------------------------------------------------
    | Konsultasi Pelanggan
    |--------------------------------------------------------------------------
    */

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

    /*
    |--------------------------------------------------------------------------
    | Pembayaran
    |--------------------------------------------------------------------------
    */

    Route::get('/pesanan/{order}/pembayaran', [PaymentController::class, 'show'])
        ->name('pembayaran.show');

    Route::post('/pesanan/{order}/pembayaran', [PaymentController::class, 'store'])
        ->name('pembayaran.store');

    /*
    |--------------------------------------------------------------------------
    | Riwayat dan Detail Pesanan
    |--------------------------------------------------------------------------
    */

    Route::get('/pesanan-saya', [MyOrderController::class, 'index'])
        ->name('pesanan.index');

    Route::get('/pesanan-saya/{order}', [MyOrderController::class, 'show'])
        ->name('pesanan.show');

    /*
    |--------------------------------------------------------------------------
    | Pengajuan Retur Pelanggan
    |--------------------------------------------------------------------------
    */

    Route::get('/pesanan-saya/{order}/retur', [ReturnRequestController::class, 'create'])
        ->name('pesanan.retur.create');

    Route::post('/pesanan-saya/{order}/retur', [ReturnRequestController::class, 'store'])
        ->name('pesanan.retur.simpan');
});
