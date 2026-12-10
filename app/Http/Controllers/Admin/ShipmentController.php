<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengiriman\KirimPengirimanRequest;
use App\Http\Requests\Pengiriman\SimpanPengirimanRequest;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\OrderWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Pengiriman — Tahap 15.
 *
 * BENTUK YANG DIPILIH: BERBASIS INVOICE, BUKAN PELACAKAN KURIR
 *
 * Tidak ada peta, tidak ada panggilan ke API kurir, tidak ada perhitungan
 * ongkir otomatis. Yang dikerjakan modul ini cuma tiga hal:
 *
 *   1. mencatat paket dikemas, pakai kurir apa
 *   2. mencetak INVOICE / SURAT JALAN yang ditempel di paket
 *   3. mencatat nomor resi dan tanggal terima
 *
 * Alasannya praktis. Integrasi kurir butuh akun bisnis dan kunci API yang
 * bisa kedaluwarsa, dan kalau layanannya mati saat demo, seluruh modul
 * pengiriman ikut mati. Surat jalan yang dicetak sendiri selalu bekerja, dan
 * memang itu yang dipakai percetakan sehari-hari: satu lembar yang
 * ditandatangani penerima.
 *
 * Ongkir tetap ada di orders.shipping_cost, diisi saat checkout — bukan
 * dihitung modul ini, karena bergantung alamat dan berat.
 *
 * DUA LANGKAH, BUKAN SATU
 *
 *   siapkan -> paket dikemas, surat jalan bisa dicetak   (status 'disiapkan')
 *   kirim   -> diserahkan ke kurir, resi diisi           (status 'dikirim')
 *
 * Dipisah karena di antara keduanya ada jeda nyata. Surat jalan dicetak pagi,
 * kurir datang sore. Kalau dijadikan satu formulir, admin terpaksa mengarang
 * nomor resi supaya datanya mau tersimpan.
 */
class ShipmentController extends Controller
{
    public function __construct(
        private readonly OrderWorkflowService $alur
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Daftar
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        /*
         * Tiga kelompok, masing-masing menjawab satu pertanyaan admin:
         *
         *   siapKirim      "apa yang harus dikemas hari ini"
         *   diJalan        "apa yang sudah di tangan kurir"
         *   menungguLunas  "apa yang tertahan karena belum dibayar"
         *
         * Dipisah jadi tiga variabel, bukan satu daftar bercampur dengan
         * kolom status. Daftar bercampur memaksa admin menyaring dengan mata,
         * dan pekerjaan yang harus dikerjakan hari ini tenggelam di antara
         * yang sudah jalan.
         */
        $siapKirim = Order::query()
            ->with(['user', 'items', 'shipments'])
            ->berstatus(Order::STATUS_SIAP_KIRIM)
            ->orderBy('submitted_at')
            ->get();

        $diJalan = Order::query()
            ->with(['user', 'shipmentTerakhir'])
            ->berstatus(Order::STATUS_DIKIRIM)
            ->orderBy('submitted_at')
            ->get();

        /*
         * Pesanan yang produksinya kelar tapi pelunasannya belum masuk.
         *
         * Tidak ada tombol aksi di daftar ini — sejak Tahap 13 ada,
         * perpindahan ke siap_kirim terjadi otomatis saat admin memverifikasi
         * bukti pelunasan di halaman Pesanan Masuk. Daftar ini murni
         * pemberitahuan: inilah paket yang tertahan, dan tertahannya karena
         * uang, bukan karena produksi.
         */
        $menungguLunas = Order::query()
            ->with(['user', 'payments'])
            ->berstatus(Order::STATUS_MENUNGGU_PELUNASAN)
            ->orderBy('submitted_at')
            ->get();

        return view('admin.pengiriman.index', [
            'siapKirim'     => $siapKirim,
            'diJalan'       => $diJalan,
            'menungguLunas' => $menungguLunas,

            /*
             * Pengiriman yang sudah diterima, tujuh hari terakhir. Bukan
             * seluruh riwayat — daftar yang panjangnya tumbuh tanpa batas
             * tidak dipakai siapa pun dan membuat halaman makin lambat setiap
             * bulan.
             */
            'baruDiterima'  => Shipment::query()
                ->with('order.user')
                ->where('status', Shipment::STATUS_DITERIMA)
                ->where('delivered_at', '>=', now()->subDays(7))
                ->latest('delivered_at')
                ->get(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Membuat pengiriman
    |--------------------------------------------------------------------------
    */

    public function buat(Order $order): View
    {
        $order->load(['user', 'items', 'shipments']);

        return view('admin.pengiriman.buat', [
            'order' => $order,

            /*
             * Daftar kurir diambil dari konstanta Model, bukan ditulis ulang
             * di view. Kolomnya varchar dan formulirnya mengizinkan isian
             * bebas, jadi daftar ini cuma pintasan — bukan pembatas.
             */
            'kurir' => Shipment::KURIR_UMUM,
        ]);
    }

    public function simpan(SimpanPengirimanRequest $request, Order $order): RedirectResponse
{
    try {
        $shipment = $this->alur->siapkanPengiriman(
            $order,
            $request->validated(),
            auth()->id()
        );

        return redirect()
            ->route('panel.pengiriman.invoice', $shipment)
            ->with('berhasil',
                'Pengiriman dibuat. Invoice / surat jalan siap dicetak dan ditempel di paket.');

    } catch (\Throwable $e) {
        Log::error('Gagal menyimpan pengiriman', [
            'order_id' => $order->id,
            'order_code' => $order->order_code,
            'admin_id' => auth()->id(),
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);

        throw $e;
    }
}
    /*
    |--------------------------------------------------------------------------
    | Invoice / surat jalan
    |--------------------------------------------------------------------------
    */

    /**
     * Lembar yang dicetak dan ditempel di paket.
     *
     * Memakai layout tersendiri (layouts.cetak), bukan layouts.app, karena
     * navigasi dan latar neon tidak ada gunanya di atas kertas — dan latar
     * gelap menghabiskan satu kartrid per beberapa lembar.
     */
    public function invoice(Shipment $shipment): View
    {
        $shipment->load([
            'order.user',
            'order.items.options',
            'order.payments',
        ]);

        return view('admin.pengiriman.invoice', [
            'shipment' => $shipment,
            'order'    => $shipment->order,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Aksi
    |--------------------------------------------------------------------------
    */

    public function kirim(KirimPengirimanRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->alur->kirim($shipment, $request->validated(), auth()->id());

        return redirect()
            ->route('panel.pengiriman.index')
            ->with('berhasil',
                'Pesanan ' . $shipment->order->order_code . ' ditandai dikirim via '
                . $shipment->courier
                . ($shipment->tracking_number ? ' — resi ' . $shipment->tracking_number : '')
                . '.');
    }

    public function diterima(Shipment $shipment): RedirectResponse
    {
        $this->alur->tandaiDiterima($shipment, auth()->id());

        return back()->with('berhasil',
            'Pesanan ' . $shipment->order->order_code
            . ' dinyatakan diterima. Status pesanan sekarang Selesai.');
    }
}
