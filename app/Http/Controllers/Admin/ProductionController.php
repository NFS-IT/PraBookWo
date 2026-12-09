<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Produksi\CatatanTahapRequest;
use App\Models\Order;
use App\Models\ProductionStage;
use App\Services\OrderWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Papan kerja produksi — Tahap 14.
 *
 * SIAPA YANG MEMAKAI HALAMAN INI
 *
 * Operator dan admin, dua-duanya, lewat middleware 'role:admin,operator'.
 * Kelasnya ditaruh di namespace Admin\ karena seluruh panel memang ada di
 * sana — lihat DashboardController yang juga dipakai operator. "Admin" di
 * sini berarti "panel pengelola", bukan "khusus peran admin".
 *
 * PERHATIKAN YANG TIDAK ADA DI CONTROLLER INI
 *
 * Tidak ada satu pun $order->status = '...' dan tidak ada satu pun
 * OrderStatusLog::create(). Semuanya diserahkan ke OrderWorkflowService.
 * Controller ini cuma menerjemahkan klik tombol jadi pemanggilan service,
 * lalu menyusun pesan baliknya.
 *
 * Penjagaan urutan tahap juga ada di service, bukan di sini — karena
 * permintaan POST bisa dikirim langsung tanpa melewati halaman mana pun.
 * ValidationException yang dilempar service otomatis mengembalikan pengguna
 * ke halaman sebelumnya dengan pesannya, ditampilkan blok $errors di layout.
 */
class ProductionController extends Controller
{
    /**
     * Service disuntik lewat constructor, bukan dibuat dengan new di setiap
     * method. Laravel yang membuatnya, dan di pengujian bisa diganti tiruan
     * tanpa menyentuh berkas ini.
     */
    public function __construct(
        private readonly OrderWorkflowService $alur
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Papan kerja
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        /*
         * with() di sini bukan penghalusan, tapi keharusan.
         *
         * Papan kerja menampilkan empat lencana tahap untuk setiap pesanan.
         * Tanpa eager load, satu halaman berisi 20 pesanan menembak 1 query
         * daftar + 20 query tahap + 20 query pelanggan + 20 query operator.
         * Enam puluh satu query untuk satu halaman.
         *
         * Dengan with(), jumlahnya tetap empat berapa pun banyak barisnya.
         * Inilah masalah N+1, dan satu baris ini yang menyelesaikannya.
         */
        $dikerjakan = Order::query()
            ->with(['user', 'productionStages.operator', 'items'])
            ->berstatus(Order::STATUS_ANTRIAN_PRODUKSI, Order::STATUS_PRODUKSI)
            ->orderBy('submitted_at')
            ->get();

        /*
         * Tahap yang sedang berjalan di seluruh percetakan, siapa pun
         * operatornya. Ini yang dilihat admin untuk tahu mesin mana sedang
         * jalan tanpa membuka pesanan satu per satu.
         */
        $sedangBerjalan = ProductionStage::query()
            ->with(['order.user', 'operator'])
            ->where('status', ProductionStage::STATUS_BERJALAN)
            ->urut()
            ->get();

        return view('admin.produksi.index', [
            'dikerjakan'     => $dikerjakan,
            'sedangBerjalan' => $sedangBerjalan,

            'jumlahAntrian'  => $dikerjakan->where('status', Order::STATUS_ANTRIAN_PRODUKSI)->count(),
            'jumlahProduksi' => $dikerjakan->where('status', Order::STATUS_PRODUKSI)->count(),

            /*
             * Pesanan yang produksinya baru kelar dan sekarang menunggu uang
             * atau menunggu dikemas. Ditampilkan supaya operator tahu
             * pekerjaannya sudah diterima dan tidak menanyakannya ke admin.
             */
            'baruSelesai' => Order::query()
                ->with(['user', 'productionStages'])
                ->berstatus(Order::STATUS_MENUNGGU_PELUNASAN, Order::STATUS_SIAP_KIRIM)
                ->orderBy('submitted_at')
                ->get(),

            /*
             * Rata-rata lama tiap tahap, dihitung dari baris yang sudah
             * selesai. Inilah angka yang tidak akan pernah bisa dijawab kalau
             * kemajuan produksi cuma disimpan sebagai satu kolom status di
             * tabel orders — alasan utama production_stages dibuat sebagai
             * tabel tersendiri.
             */
            'rataDurasi'     => $this->rataDurasiPerTahap(),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load([
            'user',
            'items',
            'productionStages.operator',
            'statusLogs.changedBy',
            'shipments',
            'returns',
        ]);

        return view('admin.produksi.show', [
            'order' => $order,
            'tahap' => $order->productionStages,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Aksi
    |--------------------------------------------------------------------------
    */

    /**
     * Operator mengambil satu tahap dan mulai mengerjakannya.
     */
    public function mulaiTahap(ProductionStage $productionStage): RedirectResponse
    {
        $this->alur->mulaiTahap($productionStage, auth()->id());

        return back()->with('berhasil',
            'Tahap ' . $productionStage->labelTahap() . ' dimulai. '
            . 'Dicatat atas nama ' . auth()->user()->name . '.');
    }

    /**
     * Operator menandai satu tahap selesai.
     *
     * Kalau ini tahap keempat, status pesanan ikut pindah sendiri di dalam
     * service. Controller cuma perlu membaca status SESUDAHNYA untuk menyusun
     * pesan yang tepat — lihat refresh() di bawah.
     */
    public function selesaikanTahap(
        CatatanTahapRequest $request,
        ProductionStage $productionStage
    ): RedirectResponse {
        $this->alur->selesaikanTahap(
            $productionStage,
            auth()->id(),
            $request->input('note')
        );

        /*
         * refresh() membaca ulang baris pesanan dari database.
         *
         * Perlu karena service baru saja mungkin memindahkan statusnya, dan
         * objek yang dipegang controller ini masih memuat nilai lama. Tanpa
         * refresh, pesan di bawah selalu berbunyi seolah pesanan masih di
         * produksi walaupun sudah pindah ke menunggu pelunasan.
         */
        $order = $productionStage->order->refresh();

        $pesan = 'Tahap ' . $productionStage->labelTahap() . ' selesai.';

        if ($order->status === Order::STATUS_MENUNGGU_PELUNASAN) {
            $pesan .= ' Seluruh produksi beres — pesanan sekarang menunggu pelunasan '
                . rupiah($order->sisaTagihan()) . ' dari pelanggan.';
        } elseif ($order->status === Order::STATUS_SIAP_KIRIM) {
            $pesan .= ' Seluruh produksi beres dan pesanan sudah lunas — siap dikirim.';
        }

        return back()->with('berhasil', $pesan);
    }

    /**
     * Memperbarui catatan tahap tanpa mengubah statusnya.
     *
     * Dipakai operator untuk menulis hal seperti "kertas Book Paper habis,
     * diganti HVS 80gr atas persetujuan pelanggan" — informasi yang perlu
     * dibaca admin tapi tidak berarti tahapnya sudah kelar.
     */
    public function catatTahap(
        CatatanTahapRequest $request,
        ProductionStage $productionStage
    ): RedirectResponse {
        $productionStage->update(['note' => $request->input('note')]);

        return back()->with('berhasil',
            'Catatan tahap ' . $productionStage->labelTahap() . ' diperbarui.');
    }

    /*
    |--------------------------------------------------------------------------
    | Rekap
    |--------------------------------------------------------------------------
    */

    /**
     * Rata-rata lama pengerjaan tiap tahap, dalam jam.
     *
     * @return array<string, float|null>  ['pracetak' => 3.4, 'cetak' => null, ...]
     */
    private function rataDurasiPerTahap(): array
    {
        $selesai = ProductionStage::query()
            ->where('status', ProductionStage::STATUS_SELESAI)
            ->whereNotNull('started_at')
            ->whereNotNull('finished_at')
            ->get(['stage', 'started_at', 'finished_at']);

        $hasil = [];

        foreach (ProductionStage::STAGE_URUT as $stage) {
            $baris = $selesai->where('stage', $stage);

            /*
             * Dihitung di PHP, bukan dengan AVG di SQL.
             *
             * Alasannya portabilitas: selisih dua timestamp ditulis berbeda di
             * PostgreSQL (EXTRACT EPOCH), MySQL (TIMESTAMPDIFF), dan SQLite
             * (julianday). Menulis salah satunya mengikat project ini ke satu
             * database.
             *
             * Jumlah baris yang dihitung kecil — hanya tahap yang sudah
             * selesai — jadi biayanya tidak terasa.
             */
            $hasil[$stage] = $baris->isEmpty()
                ? null
                : round($baris->avg(
                    fn (ProductionStage $t) => $t->started_at->diffInMinutes($t->finished_at) / 60
                ), 1);
        }

        return $hasil;
    }
}
