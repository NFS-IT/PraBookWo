<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\ProductionStage;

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

    /**
     * Membuat empat tahap produksi untuk pesanan yang DP-nya diverifikasi.
     */
    public function siapkanTahapProduksi(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            foreach (ProductionStage::template() as $tahap) {
                ProductionStage::firstOrCreate(
                    [
                        'order_id' => $order->id,
                        'stage' => $tahap['stage'],
                    ],
                    $tahap
                );
            }
        });
    }

    /**
     * Memulai satu tahap produksi.
     */
    public function mulaiTahap(
        ProductionStage $productionStage,
        int $operatorId
    ): ProductionStage {
        return DB::transaction(function () use (
            $productionStage,
            $operatorId
        ) {
            $tahap = ProductionStage::query()
                ->lockForUpdate()
                ->findOrFail($productionStage->id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($tahap->order_id);

            if ($tahap->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'tahap' => 'Tahap ini tidak sedang menunggu untuk dimulai.',
                ]);
            }

            if (! in_array($order->status, [
                Order::STATUS_ANTRIAN_PRODUKSI,
                Order::STATUS_PRODUKSI,
            ], true)) {
                throw ValidationException::withMessages([
                    'tahap' => 'Pesanan belum berada dalam proses produksi.',
                ]);
            }

            $tahapSebelumnyaBelumSelesai = ProductionStage::query()
                ->where('order_id', $order->id)
                ->where('sort_order', '<', $tahap->sort_order)
                ->where('status', '!=', 'selesai')
                ->exists();

            if ($tahapSebelumnyaBelumSelesai) {
                throw ValidationException::withMessages([
                    'tahap' => 'Selesaikan tahap sebelumnya terlebih dahulu.',
                ]);
            }

            $tahap->status = 'berjalan';
            $tahap->operator_id = $operatorId;
            $tahap->started_at = now();
            $tahap->save();

            if ($order->status === Order::STATUS_ANTRIAN_PRODUKSI) {
                $this->transition(
                    $order,
                    Order::STATUS_PRODUKSI,
                    $operatorId,
                    'Produksi pesanan mulai dikerjakan.'
                );
            }

            return $tahap;
        });
    }

    /**
     * Menyelesaikan satu tahap produksi.
     */
    public function selesaikanTahap(
        ProductionStage $productionStage,
        int $operatorId,
        ?string $note = null
    ): Order {
        return DB::transaction(function () use (
            $productionStage,
            $operatorId,
            $note
        ) {
            $tahap = ProductionStage::query()
                ->lockForUpdate()
                ->findOrFail($productionStage->id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($tahap->order_id);

            if ($tahap->status !== 'berjalan') {
                throw ValidationException::withMessages([
                    'tahap' => 'Hanya tahap yang sedang berjalan yang dapat diselesaikan.',
                ]);
            }

            $tahap->status = 'selesai';
            $tahap->finished_at = now();
            $tahap->note = $note;
            $tahap->save();

            $semuaTahapSelesai = ! ProductionStage::query()
                ->where('order_id', $order->id)
                ->where('status', '!=', 'selesai')
                ->exists();

            if ($semuaTahapSelesai) {
                return $this->transition(
                    $order,
                    Order::STATUS_MENUNGGU_PELUNASAN,
                    $operatorId,
                    'Seluruh tahap produksi telah selesai.'
                );
            }

            return $order;
        });
    }

}
