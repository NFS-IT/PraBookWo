<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    /**
     * Menampilkan tagihan dan riwayat pembayaran pelanggan.
     */
    public function show(Order $order)
    {
        // Pastikan pesanan milik pelanggan yang sedang login.
        abort_unless($order->user_id === auth()->id(), 403);

        $order->load([
            'items',
            'payments' => fn ($query) => $query->latest(),
        ]);

        return view('pembayaran.show', [
            'order' => $order,
        ]);
    }

    /**
     * Menerima bukti pembayaran dari pelanggan.
     */
    public function store(Request $request, Order $order)
    {
        // Pastikan pesanan milik pelanggan yang sedang login.
        abort_unless($order->user_id === auth()->id(), 403);

        // Validasi data bukti transfer.
        $data = $request->validate([
            'type' => ['required', 'in:dp,pelunasan'],
            'bank_name' => ['required', 'string', 'max:50'],
            'sender_name' => ['required', 'string', 'max:255'],
            'transfer_date' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
            'proof' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ]);

        DB::transaction(function () use ($request, $order, $data) {

            // Kunci pesanan agar tidak terjadi pembayaran ganda.
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            // Tentukan nominal berdasarkan tagihan server.
            if ($data['type'] === Payment::TYPE_DP) {

                abort_unless(
                    $order->status === Order::STATUS_MENUNGGU_DP,
                    403,
                    'Pesanan belum memasuki tahap pembayaran DP.'
                );

                abort_if(
                    $order->dp_amount <= 0,
                    403,
                    'Nominal DP belum ditetapkan admin.'
                );

                $nominal = $order->dp_amount;

            } else {

                abort_unless(
                    $order->status === Order::STATUS_MENUNGGU_PELUNASAN,
                    403,
                    'Pesanan belum memasuki tahap pelunasan.'
                );

                abort_unless(
                    $order->dpSudahDiverifikasi(),
                    403,
                    'DP harus diverifikasi terlebih dahulu.'
                );

                $nominal = $order->sisaPelunasan();

                abort_if(
                    $nominal <= 0,
                    403,
                    'Tidak ada sisa tagihan yang perlu dibayar.'
                );
            }

            // Cegah bukti pembayaran ganda.
            $masihMenunggu = $order->payments()
                ->where('type', $data['type'])
                ->where('status', Payment::STATUS_MENUNGGU)
                ->exists();

            if ($masihMenunggu) {
                throw ValidationException::withMessages([
                    'proof' => 'Bukti pembayaran sebelumnya masih menunggu verifikasi.',
                ]);
            }

            // Cegah pembayaran ulang yang sudah diverifikasi.
            if ($order->pembayaranTerverifikasi($data['type'])) {
                throw ValidationException::withMessages([
                    'proof' => 'Pembayaran ini sudah diverifikasi.',
                ]);
            }

            // Simpan bukti transfer.
            $path = $request->file('proof')->store(
                'bukti-pembayaran',
                'public'
            );

            // Simpan pembayaran dengan nominal dari server.
            $order->payments()->create([
                'type' => $data['type'],
                'amount' => $nominal,
                'method' => 'transfer',
                'bank_name' => $data['bank_name'],
                'sender_name' => $data['sender_name'],
                'transfer_date' => $data['transfer_date'],
                'proof_path' => $path,
                'status' => Payment::STATUS_MENUNGGU,
            ]);
        });

        return redirect()
            ->route('pembayaran.show', $order)
            ->with(
                'sukses',
                'Bukti pembayaran berhasil dikirim. Silakan tunggu verifikasi admin.'
            );
    }
}
