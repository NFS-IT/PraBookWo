<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class MyOrderController extends Controller
{
    /**
     * Menampilkan seluruh riwayat pesanan pelanggan.
     */
    public function index()
{
    $orders = Order::query()
        ->where('user_id', auth()->id())
        ->where('status', '!=', 'draft')
        ->with(['items', 'payments'])
        ->latest('submitted_at')
        ->paginate(10);

    return view('pesanan.index', [
        'orders' => $orders,
    ]);
}
/**
 * Menampilkan detail satu pesanan milik pelanggan.
 */
public function show(Order $order)
{
    abort_unless($order->user_id === auth()->id(), 403);

    $order->load([
    'items.options',
    'payments',
]);

    return view('pesanan.show', [
        'order' => $order,
    ]);
}
}
