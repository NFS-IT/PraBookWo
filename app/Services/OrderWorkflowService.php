<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflowService
{
    /**
     * Daftar perpindahan status pesanan yang diperbolehkan.
     */
    private const TRANSITIONS = [
        Order::STATUS_DRAFT => [
            Order::STATUS_MENUNGGU_KONFIRMASI,
            Order::STATUS_DIBATALKAN,
        ],

        Order::STATUS_MENUNGGU_KONFIRMASI => [
            Order::STATUS_MENUNGGU_DP,
            Order::STATUS_DIBATALKAN,
        ],

        Order::STATUS_MENUNGGU_DP => [
            Order::STATUS_ANTRIAN_PRODUKSI,
            Order::STATUS_DIBATALKAN,
        ],

        Order::STATUS_ANTRIAN_PRODUKSI => [
            Order::STATUS_PRODUKSI,
        ],

        Order::STATUS_PRODUKSI => [
            Order::STATUS_MENUNGGU_PELUNASAN,
        ],

        Order::STATUS_MENUNGGU_PELUNASAN => [
            Order::STATUS_SIAP_KIRIM,
        ],

        Order::STATUS_SIAP_KIRIM => [
            Order::STATUS_DIKIRIM,
        ],

        Order::STATUS_DIKIRIM => [
            Order::STATUS_SELESAI,
        ],
    ];

    /**
     * Memindahkan status pesanan sekaligus mencatat riwayatnya.
     */
    public function transition(
        Order $order,
        string $statusBaru,
        ?int $changedBy = null,
        ?string $note = null
    ): Order {
        return DB::transaction(function () use (
            $order,
            $statusBaru,
            $changedBy,
            $note
        ) {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            $statusLama = $order->status;

            if ($statusLama === $statusBaru) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan sudah berada pada status tersebut.',
                ]);
            }

            if (! array_key_exists($statusBaru, Order::STATUS_LABEL)) {
                throw ValidationException::withMessages([
                    'status' => 'Status pesanan tidak valid.',
                ]);
            }

            if (! in_array(
                $statusBaru,
                self::TRANSITIONS[$statusLama] ?? [],
                true
            )) {
                throw ValidationException::withMessages([
                    'status' => "Pesanan tidak dapat berpindah dari {$statusLama} ke {$statusBaru}.",
                ]);
            }

            $order->status = $statusBaru;
            $order->save();

            $order->statusLogs()->create([
                'changed_by' => $changedBy,
                'from_status' => $statusLama,
                'to_status' => $statusBaru,
                'note' => $note,
            ]);

            return $order;
        });
    }
}
