<?php

namespace App\Http\Controllers\Admin;
use Illuminate\Http\Request;
use App\Services\OrderWorkflowService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;

class OrderController extends Controller
{
    /**
     * Menampilkan daftar pesanan yang masuk.
     */
    public function index()
    {
        $orders = Order::query()
            ->where('status', '!=', Order::STATUS_DRAFT)
            ->with(['user', 'items'])
            ->latest('submitted_at')
            ->paginate(15);

        return view('admin.pesanan.index', [
            'orders' => $orders,
        ]);
    }
    /**
 * Menampilkan detail satu pesanan untuk Admin.
 */
public function show(Order $order)
{
    $order->load([
        'user',
        'items.options',
        'payments.verifiedBy',
        'statusLogs.changedBy',

        /*
         | Ditambahkan di Tahap 14-16 untuk bagian "Tahap Lanjutan" di bawah
         | halaman. Tanpa tiga baris ini, view tetap jalan — Eloquent memuat
         | relasinya sendiri saat pertama dipanggil — tapi setiap kiriman dan
         | setiap return menembak query tersendiri. Dimuat di sini supaya
         | jumlah query tetap sama berapa pun isinya.
         */
        'productionStages',
        'shipments',
        'returns',
    ]);

    return view('admin.pesanan.show', [
        'order' => $order,
    ]);
}
/**
 * Mengonfirmasi pesanan dan menetapkan DP sebesar 50%.
 */
public function konfirmasi(
    Order $order,
    OrderWorkflowService $workflow
) {
    DB::transaction(function () use ($order, $workflow) {

        $order = Order::query()
            ->lockForUpdate()
            ->findOrFail($order->id);

        if ($order->status !== Order::STATUS_MENUNGGU_KONFIRMASI) {
            throw ValidationException::withMessages([
                'pesanan' => 'Pesanan ini tidak dapat dikonfirmasi.',
            ]);
        }

        // DP sebesar 50% dari total pesanan.
        $order->dp_amount = round((float) $order->total * 0.5, 2);
        $order->save();

        // Ubah status sekaligus catat riwayatnya.
        $workflow->transition(
            $order,
            Order::STATUS_MENUNGGU_DP,
            auth()->id(),
            'Pesanan dikonfirmasi Admin. DP ditetapkan sebesar 50%.'
        );
    });

    return redirect()
        ->back()
        ->with('berhasil', 'Pesanan berhasil dikonfirmasi. Tagihan DP telah ditetapkan.');
}
/**
 * Memverifikasi bukti pembayaran pelanggan.
 */
public function verifikasi(
    Payment $payment,
    OrderWorkflowService $workflow
) {
    DB::transaction(function () use ($payment, $workflow) {

        $payment = Payment::query()
            ->lockForUpdate()
            ->findOrFail($payment->id);

        $order = Order::query()
            ->lockForUpdate()
            ->findOrFail($payment->order_id);

        if ($payment->status !== Payment::STATUS_MENUNGGU) {
            throw ValidationException::withMessages([
                'pembayaran' => 'Bukti pembayaran ini sudah diproses.',
            ]);
        }

        if ($payment->type === Payment::TYPE_DP) {
            if ($order->status !== Order::STATUS_MENUNGGU_DP) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Pesanan tidak sedang menunggu pembayaran DP.',
                ]);
            }

            if ($payment->amount != $order->dp_amount) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Nominal DP tidak sesuai tagihan.',
                ]);
            }

            if ($order->dpSudahDiverifikasi()) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'DP pesanan ini sudah diverifikasi.',
                ]);
            }
        } elseif ($payment->type === Payment::TYPE_PELUNASAN) {
            if ($order->status !== Order::STATUS_MENUNGGU_PELUNASAN) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Pesanan tidak sedang menunggu pelunasan.',
                ]);
            }

            if (! $order->dpSudahDiverifikasi()) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'DP harus diverifikasi terlebih dahulu.',
                ]);
            }

            if ($payment->amount != $order->sisaPelunasan()) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Nominal pelunasan tidak sesuai tagihan.',
                ]);
            }

            if ($order->pembayaranTerverifikasi(Payment::TYPE_PELUNASAN)) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Pelunasan pesanan ini sudah diverifikasi.',
                ]);
            }
        } else {
            throw ValidationException::withMessages([
                'pembayaran' => 'Jenis pembayaran tidak dikenal.',
            ]);
        }

        $payment->update([
            'status' => Payment::STATUS_DIVERIFIKASI,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'note' => null,
        ]);

        /*
         |----------------------------------------------------------------------
         | Pemicu alur sesudah verifikasi — ditambahkan di Tahap 14-16
         |----------------------------------------------------------------------
         |
         | Sebelum ini, verifikasi DP hanya memindahkan status ke
         | antrian_produksi, dan verifikasi pelunasan tidak memindahkan apa-apa.
         | Dua akibatnya:
         |
         |   1. Papan kerja produksi selalu kosong. Status pesanan sudah
         |      "Antrian Produksi", tapi tabel production_stages tidak punya
         |      satu baris pun, jadi operator tidak punya apa pun untuk
         |      dikerjakan dan tidak ada pesan error yang menjelaskan kenapa.
         |
         |   2. Pesanan yang pelunasannya sudah diverifikasi berhenti di
         |      menunggu_pelunasan selamanya. Uangnya tercatat masuk, tapi
         |      pesanan tidak pernah mencapai siap_kirim, jadi tidak pernah
         |      muncul di modul pengiriman.
         |
         | Dua blok di bawah yang menutup keduanya. Keduanya berada di DALAM
         | transaksi yang sama dengan pembaruan baris pembayaran di atas —
         | jadi mustahil ada pembayaran terverifikasi tanpa akibat alurnya,
         | atau sebaliknya.
         */
        if ($payment->type === Payment::TYPE_DP) {

            /*
             * Urutannya: buat tahapnya dulu, baru pindahkan statusnya.
             *
             * Kalau dibalik, ada jeda sesaat ketika pesanan sudah berstatus
             * "Antrian Produksi" sementara tahapnya belum ada. Di dalam satu
             * transaksi jeda itu tidak terlihat dari luar, tapi urutan ini
             * tetap dipilih supaya pembacanya tidak perlu memikirkannya.
             */
            $workflow->siapkanTahapProduksi($order);

            $workflow->transition(
                $order,
                Order::STATUS_ANTRIAN_PRODUKSI,
                auth()->id(),
                'Pembayaran DP berhasil diverifikasi Admin. '
                . 'Pesanan masuk antrian produksi dan empat tahap kerjanya dibuat.'
            );
        }

        if ($payment->type === Payment::TYPE_PELUNASAN) {
            $workflow->transition(
                $order,
                Order::STATUS_SIAP_KIRIM,
                auth()->id(),
                'Pelunasan berhasil diverifikasi Admin. Pesanan siap dikemas dan dikirim.'
            );
        }
    });

    return redirect()
        ->back()
        ->with('berhasil', 'Pembayaran berhasil diverifikasi.');
}
/**
 * Menolak bukti pembayaran pelanggan.
 */
public function tolak(Request $request, Payment $payment)
{
    $data = $request->validate([
        'note' => ['required', 'string', 'min:5', 'max:1000'],
    ], [
        'note.required' => 'Alasan penolakan wajib diisi.',
        'note.min' => 'Alasan penolakan minimal 5 karakter.',
    ]);

    DB::transaction(function () use ($payment, $data) {

        $payment = Payment::query()
            ->lockForUpdate()
            ->findOrFail($payment->id);

        if ($payment->status !== Payment::STATUS_MENUNGGU) {
            throw ValidationException::withMessages([
                'pembayaran' => 'Bukti pembayaran ini sudah diproses.',
            ]);
        }

        $payment->update([
            'status' => Payment::STATUS_DITOLAK,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'note' => $data['note'],
        ]);
    });

    return redirect()
        ->back()
        ->with('berhasil', 'Bukti pembayaran berhasil ditolak.');
}
}
