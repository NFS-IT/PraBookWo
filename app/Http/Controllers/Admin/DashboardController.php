<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Payment;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.beranda', [
            // Statistik umum
            'jumlahPengguna' => User::count(),
            'jumlahKategori' => ServiceCategory::count(),
            'jumlahPesanan' => Order::where(
                'status',
                '!=',
                Order::STATUS_DRAFT
            )->count(),

            // Statistik operasional pesanan
            'menungguKonfirmasi' => Order::where(
                'status',
                Order::STATUS_MENUNGGU_KONFIRMASI
            )->count(),

            'antrianProduksi' => Order::where(
                'status',
                Order::STATUS_ANTRIAN_PRODUKSI
            )->count(),

            // Statistik pembayaran
            'menungguVerifikasi' => Payment::menunggu()->count(),

            /*
             | Statistik tiga modul yang ditambahkan di Tahap 14-16.
             |
             | sedangProduksi memakai scope berstatus() dengan DUA argumen,
             | bukan where() biasa: pesanan yang "sedang di produksi" mencakup
             | yang masih di antrian maupun yang sudah dikerjakan. Memisahnya
             | jadi dua angka di dasbor cuma menambah kotak tanpa menambah
             | informasi.
             */
            'sedangProduksi' => Order::berstatus(
                Order::STATUS_ANTRIAN_PRODUKSI,
                Order::STATUS_PRODUKSI
            )->count(),

            'perluDikemas' => Order::where(
                'status',
                Order::STATUS_SIAP_KIRIM
            )->count(),

            'sedangDikirim' => Order::where(
                'status',
                Order::STATUS_DIKIRIM
            )->count(),

            'returPerluDitinjau' => OrderReturn::perluDitinjau()->count(),

            // Sebaran pengguna
            'perPeran' => User::query()
                ->selectRaw('role, count(*) as jumlah')
                ->groupBy('role')
                ->pluck('jumlah', 'role'),
        ]);
    }
}
