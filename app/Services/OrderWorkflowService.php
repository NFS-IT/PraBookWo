<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\ProductionStage;
use App\Models\Shipment;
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

        /*
         * Satu-satunya jalan mundur di seluruh tabel ini.
         *
         * Dipakai ketika admin menyetujui return dengan keputusan cetak
         * ulang: barangnya memang sudah sampai, tapi harus dikerjakan lagi
         * dari awal. Tanpa baris ini, putuskanReturn() ditolak oleh
         * transition() dengan pesan "tidak dapat berpindah dari selesai ke
         * produksi", dan fitur cetak ulang mati.
         */
        Order::STATUS_SELESAI => [
            Order::STATUS_PRODUKSI,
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

    /*
    |--------------------------------------------------------------------------
    | Pengiriman
    |--------------------------------------------------------------------------
    */

    /**
     * Membuat baris pengiriman untuk pesanan yang sudah siap kirim.
     *
     * Status pesanan TIDAK berubah di sini, dan itu disengaja. Paket yang
     * sudah dikemas belum berarti sudah berangkat — surat jalan dicetak pagi,
     * kurir datang sore. Pesanan baru pindah ke 'dikirim' lewat kirim().
     */
    public function siapkanPengiriman(
        Order $order,
        array $data,
        ?int $adminId = null
    ): Shipment {
        return DB::transaction(function () use ($order, $data, $adminId) {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($order->status !== Order::STATUS_SIAP_KIRIM) {
                throw ValidationException::withMessages([
                    'pengiriman' => 'Pengiriman hanya bisa dibuat untuk pesanan berstatus Siap Kirim.',
                ]);
            }

            /*
             * Satu pesanan boleh punya lebih dari satu pengiriman — itu yang
             * terjadi kalau ada return yang diputuskan cetak ulang. Yang tidak
             * boleh adalah DUA pengiriman aktif sekaligus, karena admin jadi
             * tidak tahu surat jalan mana yang berlaku.
             */
            $adaYangAktif = $order->shipments()
                ->whereIn('status', [
                    Shipment::STATUS_DISIAPKAN,
                    Shipment::STATUS_DIKIRIM,
                ])
                ->exists();

            if ($adaYangAktif) {
                throw ValidationException::withMessages([
                    'pengiriman' => 'Pesanan ini masih punya pengiriman yang belum selesai.',
                ]);
            }

            $shipment = $order->shipments()->create([
                'courier' => $data['courier'],
                'tracking_number' => $data['tracking_number'] ?? null,
                'status' => Shipment::STATUS_DISIAPKAN,
                'note' => $data['note'] ?? null,
            ]);

            /*
             * Dicatat di riwayat pesanan meski statusnya tidak berpindah.
             * Pelanggan yang membuka halaman pelacakan perlu melihat bahwa
             * paketnya sudah dikemas, bukan cuma "siap kirim" yang diam.
             */
            $order->statusLogs()->create([
                'changed_by' => $adminId,
                'from_status' => $order->status,
                'to_status' => $order->status,
                'note' => 'Paket dikemas, surat jalan dibuat. Kurir: '.$data['courier'].'.',
            ]);

            return $shipment;
        });
    }

    /**
     * Menyerahkan paket ke kurir: resi diisi, pesanan pindah ke 'dikirim'.
     */
    public function kirim(
        Shipment $shipment,
        array $data,
        ?int $adminId = null
    ): Shipment {
        return DB::transaction(function () use ($shipment, $data, $adminId) {
            $baris = Shipment::query()
                ->lockForUpdate()
                ->findOrFail($shipment->id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($baris->order_id);

            if ($baris->status !== Shipment::STATUS_DISIAPKAN) {
                throw ValidationException::withMessages([
                    'pengiriman' => 'Hanya paket yang masih dikemas yang bisa ditandai dikirim.',
                ]);
            }

            /*
             * Pemeriksaan resi diulang di sini, padahal KirimPengirimanRequest
             * sudah melakukannya. Bukan pengulangan sia-sia: FormRequest hanya
             * menjaga pintu HTTP, sedangkan method ini juga dipanggil dari
             * seeder dan test. Aturan bisnis yang hanya dijaga di formulir
             * bukan aturan bisnis.
             */
            $resi = $data['tracking_number'] ?? null;

            if ($baris->butuhResi() && blank($resi)) {
                throw ValidationException::withMessages([
                    'tracking_number' => 'Nomor resi wajib diisi untuk kurir '.$baris->courier.'.',
                ]);
            }

            $baris->tracking_number = $resi;
            $baris->status = Shipment::STATUS_DIKIRIM;
            $baris->shipped_at = now();

            if (filled($data['note'] ?? null)) {
                $baris->note = $data['note'];
            }

            $baris->save();

            $this->transition(
                $order,
                Order::STATUS_DIKIRIM,
                $adminId,
                'Paket diserahkan ke '.$baris->courier
                    .($resi ? ' dengan resi '.$resi : '').'.'
            );

            /*
             * Instance milik controller ikut disegarkan. Tanpa ini, pesan
             * "ditandai dikirim via JNE — resi 123" di ShipmentController
             * membaca nilai lama dan resinya tidak ikut tampil.
             */
            $shipment->refresh();

            return $shipment;
        });
    }

    /**
     * Paket dinyatakan diterima — oleh admin maupun oleh pelanggan sendiri.
     *
     * Satu method untuk dua tombol, supaya tidak ada kemungkinan jalur
     * pelanggan lupa mengisi completed_at sementara jalur admin mengisinya.
     */
    public function tandaiDiterima(
        Shipment $shipment,
        ?int $changedBy = null
    ): Shipment {
        return DB::transaction(function () use ($shipment, $changedBy) {
            $baris = Shipment::query()
                ->lockForUpdate()
                ->findOrFail($shipment->id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($baris->order_id);

            if ($baris->status !== Shipment::STATUS_DIKIRIM) {
                throw ValidationException::withMessages([
                    'pengiriman' => 'Hanya paket yang sedang dikirim yang bisa ditandai diterima.',
                ]);
            }

            $baris->status = Shipment::STATUS_DITERIMA;
            $baris->delivered_at = now();
            $baris->save();

            $order = $this->transition(
                $order,
                Order::STATUS_SELESAI,
                $changedBy,
                'Paket dinyatakan diterima.'
            );

            $order->completed_at = now();
            $order->save();

            $shipment->refresh();

            return $shipment;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Return
    |--------------------------------------------------------------------------
    */

    /**
     * Pelanggan mengajukan return atas pesanan yang sudah selesai.
     */
    public function ajukanReturn(
        Order $order,
        int $userId,
        array $data
    ): OrderReturn {
        return DB::transaction(function () use ($order, $userId, $data) {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($order->status !== Order::STATUS_SELESAI) {
                throw ValidationException::withMessages([
                    'retur' => 'Return hanya bisa diajukan untuk pesanan yang sudah selesai.',
                ]);
            }

            /*
             * Satu pengajuan berjalan per pesanan.
             *
             * Tanpa penjagaan ini, pelanggan yang menekan tombol kirim dua
             * kali membuat dua baris identik, dan admin meninjau pekerjaan
             * yang sama dua kali.
             */
            $sudahAda = $order->returns()
                ->whereIn('status', [
                    OrderReturn::STATUS_DIAJUKAN,
                    OrderReturn::STATUS_DISETUJUI,
                ])
                ->exists();

            if ($sudahAda) {
                throw ValidationException::withMessages([
                    'retur' => 'Masih ada pengajuan return yang sedang diproses untuk pesanan ini.',
                ]);
            }

            return $order->returns()->create([
                'user_id' => $userId,
                'reason' => $data['reason'],
                'description' => $data['description'],
                'photo_path' => $data['photo_path'] ?? null,
                'status' => OrderReturn::STATUS_DIAJUKAN,
            ]);
        });
    }

    /**
     * Admin memutuskan pengajuan return.
     *
     * Tiga kemungkinan, dan akibatnya ke pesanan berbeda-beda:
     *
     *   tolak                 pesanan tidak bergerak sama sekali
     *   setujui + refund      pesanan tetap selesai, nominal dicatat
     *   setujui + cetak_ulang pesanan kembali ke produksi, tahap dibuat ulang
     */
    public function putuskanReturn(
        OrderReturn $orderReturn,
        int $adminId,
        array $data
    ): OrderReturn {
        return DB::transaction(function () use ($orderReturn, $adminId, $data) {
            $retur = OrderReturn::query()
                ->lockForUpdate()
                ->findOrFail($orderReturn->id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($retur->order_id);

            if ($retur->status !== OrderReturn::STATUS_DIAJUKAN) {
                throw ValidationException::withMessages([
                    'retur' => 'Pengajuan ini sudah pernah diputuskan.',
                ]);
            }

            $retur->handled_by = $adminId;
            $retur->handled_at = now();
            $retur->admin_note = $data['admin_note'] ?? null;

            if (($data['keputusan'] ?? null) === 'tolak') {
                $retur->status = OrderReturn::STATUS_DITOLAK;
                $retur->save();

                $order->statusLogs()->create([
                    'changed_by' => $adminId,
                    'from_status' => $order->status,
                    'to_status' => $order->status,
                    'note' => 'Pengajuan return ditolak.',
                ]);

                $orderReturn->refresh();

                return $orderReturn;
            }

            $retur->status = OrderReturn::STATUS_DISETUJUI;
            $retur->resolution = $data['resolution'];

            if ($retur->resolution === OrderReturn::RESOLUTION_REFUND) {
                $retur->refund_amount = $data['refund_amount'];
                $retur->save();

                /*
                 * Pesanan sengaja dibiarkan 'selesai'. Barangnya memang sudah
                 * sampai dan memang sudah dikerjakan; yang dikembalikan uang,
                 * bukan pekerjaannya. Menariknya mundur ke status lain akan
                 * membuat laporan produksi menghitung ulang pesanan yang
                 * sebenarnya tidak dikerjakan ulang.
                 */
                $order->statusLogs()->create([
                    'changed_by' => $adminId,
                    'from_status' => $order->status,
                    'to_status' => $order->status,
                    'note' => 'Return disetujui dengan pengembalian dana.',
                ]);

                $orderReturn->refresh();

                return $orderReturn;
            }

            $retur->save();

            /*
             * Cetak ulang: pesanan benar-benar dikerjakan lagi.
             *
             * completed_at dikosongkan karena pesanannya belum selesai lagi —
             * kalau dibiarkan, laporan "pesanan selesai bulan ini" menghitung
             * pesanan yang sedang dicetak ulang sebagai sudah beres.
             */
            $order = $this->transition(
                $order,
                Order::STATUS_PRODUKSI,
                $adminId,
                'Return disetujui dengan cetak ulang. Pesanan kembali ke produksi.'
            );

            $order->completed_at = null;
            $order->save();

            $this->resetTahapProduksi($order);

            $orderReturn->refresh();

            return $orderReturn;
        });
    }

    /**
     * Penanganan return dinyatakan tuntas — uang sudah ditransfer, atau
     * barang cetak ulang sudah sampai.
     */
    public function selesaikanReturn(
        OrderReturn $orderReturn,
        int $adminId
    ): OrderReturn {
        return DB::transaction(function () use ($orderReturn, $adminId) {
            $retur = OrderReturn::query()
                ->lockForUpdate()
                ->findOrFail($orderReturn->id);

            if ($retur->status !== OrderReturn::STATUS_DISETUJUI) {
                throw ValidationException::withMessages([
                    'retur' => 'Hanya return yang sudah disetujui yang bisa dinyatakan selesai.',
                ]);
            }

            $retur->status = OrderReturn::STATUS_SELESAI;
            $retur->handled_by = $adminId;
            $retur->handled_at = now();
            $retur->save();

            $orderReturn->refresh();

            return $orderReturn;
        });
    }

    /**
     * Mengembalikan keempat tahap produksi ke keadaan awal.
     *
     * Dipakai saat cetak ulang. Barisnya tidak dihapus lalu dibuat lagi —
     * cukup dikosongkan — supaya id-nya tetap dan catatan apa pun yang
     * menunjuk ke tahap tersebut tidak menggantung.
     */
    private function resetTahapProduksi(Order $order): void
    {
        $this->siapkanTahapProduksi($order);

        ProductionStage::query()
            ->where('order_id', $order->id)
            ->update([
                'status' => 'menunggu',
                'operator_id' => null,
                'started_at' => null,
                'finished_at' => null,
                'note' => null,
                'updated_at' => now(),
            ]);
    }
}
