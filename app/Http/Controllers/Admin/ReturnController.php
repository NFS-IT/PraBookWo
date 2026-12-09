<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Retur\PutusanReturnRequest;
use App\Models\OrderReturn;
use App\Services\OrderWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Peninjauan return oleh admin — Tahap 16.
 *
 * Nama kelasnya ReturnController dan bukan sekadar Return: kelas bernama
 * "Return" saja tidak bisa dideklarasikan, karena return adalah kata kunci
 * PHP. Sama dengan alasan tabelnya dinamai order_returns, bukan returns —
 * RETURN kata kunci di PostgreSQL.
 *
 * TIGA KEPUTUSAN YANG BISA DIAMBIL
 *
 *   tolak                 pesanan tidak bergerak
 *   setujui + refund      pesanan tetap selesai, nominal dicatat
 *   setujui + cetak_ulang pesanan kembali ke produksi, tahap dibuat ulang
 *
 * Akibat ketiganya diurus OrderWorkflowService::putuskanReturn(). Controller
 * ini cuma menyampaikan isi formulir ke sana dan menyusun pesan baliknya —
 * tidak ada satu pun if soal resolution yang menyentuh status pesanan di
 * berkas ini.
 */
class ReturnController extends Controller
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
         * Tiga kelompok yang urutannya mengikuti urgensi, bukan waktu.
         *
         *   perluDitinjau  pelanggan sedang menunggu jawaban  <- paling atas
         *   ditangani      sudah diputuskan, belum dibereskan
         *   riwayat        selesai atau ditolak
         *
         * Kelompok kedua yang paling mudah terlupakan kalau tidak
         * ditampilkan: return yang disetujui dengan refund akan diam di
         * database sampai ada yang ingat mentransfer uangnya. Dengan daftar
         * ini, pekerjaan tersisa selalu kelihatan.
         */
        return view('admin.retur.index', [
            'perluDitinjau' => OrderReturn::query()
                ->with(['order.user', 'user'])
                ->perluDitinjau()
                ->oldest()
                ->get(),

            'ditangani' => OrderReturn::query()
                ->with(['order.user', 'handledBy'])
                ->where('status', OrderReturn::STATUS_DISETUJUI)
                ->latest('handled_at')
                ->get(),

            'riwayat' => OrderReturn::query()
                ->with(['order.user', 'handledBy'])
                ->whereIn('status', [OrderReturn::STATUS_SELESAI, OrderReturn::STATUS_DITOLAK])
                ->latest('handled_at')
                ->limit(30)
                ->get(),

            /*
             * Rekap per alasan. Inilah gunanya kolom reason dibuat pilihan
             * tetap dan bukan isian bebas — "cacat cetak naik tiga kali bulan
             * ini" adalah angka yang bisa dipakai memperbaiki proses produksi.
             * Dengan isian bebas, pertanyaan itu tidak bisa dijawab query apa
             * pun: "cacat", "cetaknya jelek", dan "hasilnya buram" akan
             * terhitung sebagai tiga masalah berbeda.
             */
            'perAlasan' => OrderReturn::query()
                ->selectRaw('reason, count(*) as jumlah')
                ->groupBy('reason')
                ->pluck('jumlah', 'reason'),
        ]);
    }

    public function tinjau(OrderReturn $orderReturn): View
    {
        $orderReturn->load([
            'order.user',
            'order.items',
            'order.productionStages',
            'order.shipments',
            'order.payments',
            'user',
            'handledBy',
        ]);

        return view('admin.retur.tinjau', [
            'retur' => $orderReturn,
            'order' => $orderReturn->order,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Aksi
    |--------------------------------------------------------------------------
    */

    public function putuskan(PutusanReturnRequest $request, OrderReturn $orderReturn): RedirectResponse
    {
        $this->alur->putuskanReturn($orderReturn, auth()->id(), $request->validated());

        $orderReturn->refresh();

        /*
         * Pesan disusun dari keadaan SESUDAH keputusan, bukan dari isi
         * formulir. Bedanya: kalau suatu saat service memutuskan sesuatu yang
         * berbeda dari yang diminta, pesan di layar tetap jujur.
         */
        $pesan = match (true) {
            $orderReturn->status === OrderReturn::STATUS_DITOLAK =>
                'Pengajuan return ditolak. Pelanggan bisa melihat alasannya di halaman pesanannya.',

            $orderReturn->isCetakUlang() =>
                'Return disetujui dengan cetak ulang. Pesanan ' . $orderReturn->order->order_code
                . ' kembali ke produksi dan empat tahap kerjanya sudah dibuat ulang.',

            default =>
                'Return disetujui dengan pengembalian dana '
                . rupiah($orderReturn->refund_amount)
                . '. Tandai selesai setelah uangnya ditransfer.',
        };

        return redirect()->route('panel.retur.index')->with('berhasil', $pesan);
    }

    public function selesai(OrderReturn $orderReturn): RedirectResponse
    {
        $this->alur->selesaikanReturn($orderReturn, auth()->id());

        return back()->with('berhasil', 'Penanganan return dinyatakan selesai.');
    }
}
