<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\View\View;

/**
 * Halaman bukti bahwa penjagaan peran bekerja.
 *
 * Panel yang sesungguhnya dibangun di Tahap 17. Untuk sekarang isinya cuma
 * tiga angka — yang penting bukan isinya, tapi siapa yang bisa melihatnya.
 *
 * PERHATIKAN YANG TIDAK ADA DI SINI
 *
 * Tidak ada satu pun pemeriksaan peran. Tidak ada if (isAdmin()), tidak ada
 * abort(403). Controller ini menganggap siapa pun yang sampai ke sini
 * memang berhak — dan anggapan itu dijamin oleh RoleMiddleware di
 * routes/web.php, bukan oleh kepercayaan.
 *
 * Itulah inti pemisahan tugas: controller mengurus data, middleware
 * mengurus izin.
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.beranda', [
            'jumlahPengguna' => User::count(),
            'jumlahKategori' => ServiceCategory::count(),
            'jumlahPesanan'  => Order::count(),

            /*
             * Menghitung per peran dengan SATU query, bukan tiga.
             *
             * Cara naifnya:
             *     User::berperan('admin')->count()      -> query 1
             *     User::berperan('operator')->count()   -> query 2
             *     User::berperan('customer')->count()   -> query 3
             *
             * GROUP BY mengerjakan ketiganya sekaligus di sisi database.
             * pluck('jumlah', 'role') mengubah hasilnya jadi koleksi
             * berpasangan: ['admin' => 1, 'customer' => 4, ...] — siap
             * di-@foreach di view tanpa diolah lagi.
             */
            'perPeran' => User::query()
                ->selectRaw('role, count(*) as jumlah')
                ->groupBy('role')
                ->pluck('jumlah', 'role'),
        ]);
    }
}
