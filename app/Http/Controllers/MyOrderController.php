<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Shipment;
use App\Services\OrderWorkflowService;
use Illuminate\Http\RedirectResponse;

/**
 * Halaman pesanan milik pelanggan.
 *
 * Tahap 14-16 menambahkan tiga hal ke kelas ini:
 *
 *   - show() memuat relasi produksi, pengiriman, dan return, supaya halaman
 *     pesanan bisa menampilkan ketiganya
 *   - terima() untuk tombol "Barang Sudah Saya Terima"
 *   - perhitungan $bisaDiterima dan $bisaAjukanRetur, dihitung di sini dan
 *     bukan sebagai rangkaian @if di view
 */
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
            /*
             | productionStages, shipmentTerakhir, dan returns ditambahkan di
             | Tahap 14-16 supaya kartu pesanan bisa menampilkan pita tahap
             | produksi dan lencana return.
             |
             | Tanpa with(), satu halaman berisi 10 pesanan menembak 1 query
             | daftar + 10 query tahap + 10 query kiriman + 10 query return.
             | Dengan with(), jumlahnya tetap lima berapa pun banyak barisnya.
             */
            ->with(['items', 'payments', 'productionStages', 'shipmentTerakhir', 'returns'])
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

            // Ditambahkan di Tahap 14-16.
            'productionStages',
            'shipments',
            'returns.handledBy',
            'statusLogs.changedBy',
        ]);

        /*
         | Pengiriman yang masih bisa dikonfirmasi pelanggan.
         |
         | Dihitung di controller, bukan dengan rangkaian @if di view.
         | Syaratnya dua — status pesanan 'dikirim' DAN ada baris kiriman
         | berstatus 'dikirim' — dan menuliskannya di view berarti logika yang
         | sama diulang di tombolnya dan di pesan penyertanya.
         */
        $bisaDiterima = $order->status === Order::STATUS_DIKIRIM
            ? $order->shipments->firstWhere('status', Shipment::STATUS_DIKIRIM)
            : null;

        /*
         | Return yang masih berjalan, kalau ada.
         |
         | Dipakai dua kali di view: menyembunyikan tombol "Ajukan Return",
         | dan menjelaskan kenapa tombolnya tidak ada.
         */
        $returBerjalan = $order->returns->first(fn (OrderReturn $r) => in_array(
            $r->status,
            [OrderReturn::STATUS_DIAJUKAN, OrderReturn::STATUS_DISETUJUI],
            true
        ));

        return view('pesanan.show', [
            'order'           => $order,
            'bisaDiterima'    => $bisaDiterima,
            'returBerjalan'   => $returBerjalan,
            'bisaAjukanRetur' => $order->isSelesai() && $returBerjalan === null,
        ]);
    }

    /**
     * Pelanggan menyatakan barang sudah diterima.
     *
     * Memanggil method yang SAMA dengan tombol admin di panel pengiriman
     * (OrderWorkflowService::tandaiDiterima). Jadi tidak ada kemungkinan
     * jalur pelanggan lupa mengisi delivered_at atau completed_at sementara
     * jalur admin mengisinya.
     */
    public function terima(Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        abort_unless($order->user_id === auth()->id(), 403);

        $shipment = $order->shipments()
            ->where('status', Shipment::STATUS_DIKIRIM)
            ->latest()
            ->first();

        if (! $shipment) {
            return back()->with('gagal',
                'Belum ada paket yang sedang dikirim untuk pesanan ini.');
        }

        $workflow->tandaiDiterima($shipment, auth()->id());

        return back()->with('berhasil',
            'Terima kasih. Pesanan ' . $order->order_code . ' ditandai selesai. '
            . 'Kalau ada yang tidak sesuai, Anda masih bisa mengajukan return dari halaman ini.');
    }
}
