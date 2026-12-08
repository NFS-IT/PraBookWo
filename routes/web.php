<?php

use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\StafLoginController;
use App\Http\Controllers\Auth\StafRegisterController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Tamu — dua jalur terpisah
|--------------------------------------------------------------------------
|
| Pelanggan: /register dan /login.
| Staf     : /admin/register dan /admin/login.
|
| Keduanya tidak pernah bersinggungan: akun pelanggan ditolak di pintu staf,
| dan sebaliknya (lihat kunci 'role' pada Auth::attempt di kedua controller).
|
| throttle:6,1 membatasi 6 kiriman per menit per IP, supaya form tidak bisa
| dibanjiri tebakan kata sandi atau pendaftaran massal.
|
*/
Route::middleware('guest')->group(function () {
    // Pelanggan
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:6,1');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:6,1');

    // Staf
    Route::get('/admin/register', [StafRegisterController::class, 'create'])->name('admin.register');
    Route::post('/admin/register', [StafRegisterController::class, 'store'])->middleware('throttle:6,1');

    Route::get('/admin/login', [StafLoginController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [StafLoginController::class, 'store'])->middleware('throttle:6,1');
});

/*
|--------------------------------------------------------------------------
| Sudah masuk
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    // DashboardController melempar staf ke dasbornya sendiri.
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Logout wajib POST agar tidak bisa dipicu lewat <img src="/logout">.
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});

/*
|--------------------------------------------------------------------------
| Area staf
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin,operator'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::view('/dashboard', 'admin.dashboard')->name('dashboard');

        // Pembuatan akun staf oleh admin: operator tetap 403.
        Route::middleware('role:admin')->group(function () {
            Route::get('/pengguna/tambah', [PenggunaController::class, 'create'])->name('pengguna.create');
            Route::post('/pengguna/tambah', [PenggunaController::class, 'store'])->name('pengguna.store');
        });
    });
