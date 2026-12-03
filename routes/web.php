<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Tamu (belum masuk)
|--------------------------------------------------------------------------
|
| Middleware 'guest' memantulkan pengguna yang sudah login kembali ke
| dashboard, jadi tidak ada form daftar yang muncul untuk orang yang
| sebenarnya sudah punya sesi aktif.
|
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/login', [LoginController::class, 'create'])->name('login');

    // throttle:6,1 — maksimal 6 percobaan masuk per menit per IP.
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:6,1');
});

/*
|--------------------------------------------------------------------------
| Sudah masuk
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');

    // Logout wajib POST agar tidak bisa dipicu lewat <img src="/logout">.
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
