<?php

namespace App\Http\Controllers;

use App\Http\Requests\Retur\AjukanReturnRequest;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Services\OrderWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pengajuan return oleh pelanggan — Tahap 16, sisi pelanggan.
 *
 * Dipisah dari MyOrderController karena punya satu hal yang tidak dimiliki
 * halaman pesanan: penanganan unggahan berkas. Menggabungkannya berarti satu
 * controller mengurus pembacaan halaman sekaligus penyimpanan foto, dan
 * keduanya punya alasan berubah yang berbeda.
 *
 * Ditaruh di namespace Controllers\ langsung, bukan Controllers\Customer\,
 * mengikuti pola yang sudah dipakai project ini untuk sisi pelanggan —
 * MyOrderController, PaymentController, dan ConsultationController semuanya
 * di sana.
 */
class ReturnRequestController extends Controller
{
    public function __construct(
        private readonly OrderWorkflowService $alur
    ) {}

    public function create(Order $order): View|RedirectResponse
    {
        abort_unless($order->user_id === auth()->id(), 403);

        /*
         * Dua penjagaan sebelum formulir ditampilkan.
         *
         * Keduanya juga ada di OrderWorkflowService::ajukanReturn(), dan
         * tombolnya memang tidak ditampilkan di halaman pesanan kalau
         * syaratnya tidak terpenuhi.
         *
         * Tetap ditulis di sini karena alamat /pesanan-saya/XXX/return bisa
         * diketik langsung. Yang di service menjaga datanya; yang di sini
         * supaya pelanggan dapat penjelasan, bukan halaman error.
         */
        if (! $order->isSelesai()) {
            return redirect()
                ->route('pesanan.show', $order)
                ->with('gagal',
                    'Return hanya bisa diajukan untuk pesanan yang sudah selesai. '
                    . 'Pesanan ini berstatus ' . $order->labelStatus() . '.');
        }

        $berjalan = $order->returns()
            ->whereIn('status', [OrderReturn::STATUS_DIAJUKAN, OrderReturn::STATUS_DISETUJUI])
            ->exists();

        if ($berjalan) {
            return redirect()
                ->route('pesanan.show', $order)
                ->with('perhatian', 'Pengajuan return untuk pesanan ini masih dalam penanganan.');
        }

        $order->load(['items', 'shipmentTerakhir']);

        return view('pesanan.retur-buat', [
            'order'  => $order,
            'alasan' => OrderReturn::REASON_LABEL,
        ]);
    }

    public function store(AjukanReturnRequest $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === auth()->id(), 403);

        $data = $request->safe()->except('photo_path');

        /*
         * Berkas disimpan SEBELUM baris return dibuat, dan jalurnya
         * dimasukkan ke data yang dikirim ke service.
         *
         * Urutan ini disengaja. Kalau dibalik — baris dibuat dulu, berkas
         * disimpan sesudahnya — maka kegagalan penyimpanan berkas
         * meninggalkan baris return yang menunjuk ke foto yang tidak ada.
         *
         * Risiko urutan ini adalah kebalikannya: berkas yatim di penyimpanan
         * kalau pembuatan baris gagal. Itu jauh lebih ringan — berkas nganggur
         * cuma memakan ruang, sedangkan baris yang menunjuk ke berkas hilang
         * membuat halaman peninjauan admin error.
         *
         * 'return' adalah nama folder di storage/app/public, diakses lewat
         * php artisan storage:link. Sama dengan cara bukti transfer disimpan
         * di Tahap 13.
         */
        if ($request->hasFile('photo_path')) {
            $data['photo_path'] = $request->file('photo_path')->store('return', 'public');
        }

        $retur = $this->alur->ajukanReturn($order, auth()->id(), $data);

        return redirect()
            ->route('pesanan.show', $order)
            ->with('berhasil',
                'Pengajuan return terkirim dengan alasan "' . $retur->labelAlasan() . '". '
                . 'Admin akan meninjau dan hasilnya muncul di halaman ini.');
    }
}
