<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\ProductionStage;
use App\Models\ServiceCategory;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Pesanan contoh untuk menguji alur dari konfirmasi sampai return.
 *
 * KENAPA SEEDER INI ADA
 *
 * Pemesanan lewat web sudah bisa dipakai, jadi seeder ini bukan satu-satunya
 * cara membuat pesanan. Yang sulit dilakukan manual adalah menyiapkan
 * SEMBILAN pesanan yang masing-masing berhenti di titik berbeda sepanjang
 * alur, sekaligus dengan riwayat waktu yang masuk akal.
 *
 * Tanpa itu, papan kerja produksi, daftar pengiriman, dan daftar return
 * semuanya kosong saat pertama dibuka — dan halaman kosong tidak bisa
 * diperiksa benar atau tidaknya.
 *
 * Sembilan pesanan, dan di mana masing-masing muncul:
 *
 *   1. menunggu_konfirmasi  Pesanan Masuk: tombol "Konfirmasi Pesanan"
 *   2. menunggu_dp          Pesanan Masuk: bukti DP menunggu diverifikasi
 *   3. antrian_produksi     Papan Produksi: antrian, belum disentuh
 *   4. produksi             Papan Produksi: pracetak beres, cetak berjalan
 *   5. menunggu_pelunasan   Pesanan Masuk: bukti pelunasan menunggu verifikasi
 *   6. siap_kirim           Pengiriman: perlu dikemas
 *   7. siap_kirim + dikemas Pengiriman: surat jalan ada, resi belum diisi
 *   8. dikirim              Pengiriman: dalam perjalanan
 *   9. selesai + return     Return: perlu ditinjau
 *
 * Nomor 2 dan 5 yang paling berguna: keduanya memancing pemicu alur yang
 * ditambahkan di Tahap 14-16. Verifikasi DP pada nomor 2 harus membuat empat
 * baris tahap produksi; verifikasi pelunasan pada nomor 5 harus memindahkan
 * pesanan ke siap_kirim. Keduanya bisa dicoba dengan satu klik.
 *
 * ANGKA HARGANYA BUKAN KARANGAN
 *
 * Keempat kombinasi barang di bawah memakai hasil uji PricingService yang
 * sudah diverifikasi, termasuk diskon volumenya. Jadi nota dan surat jalan
 * yang tercetak dari data seeder ini menunjukkan angka yang benar, bukan
 * angka tempelan.
 *
 * SNAPSHOT DIISI LANGSUNG, BUKAN LEWAT RELASI
 *
 * category_name, pricing_mode, base_price, dan unit_label diisi sebagai teks
 * di sini — persis seperti yang dilakukan OrderController saat pelanggan
 * memesan. Inilah pola snapshot: dokumen transaksi tidak ikut berubah kalau
 * katalog berubah.
 */
class OrderDemoSeeder extends Seeder
{
    public function run(): void
    {
        $pelanggan = User::berperan(User::ROLE_CUSTOMER)->orderBy('id')->get();
        $admin     = User::berperan(User::ROLE_ADMIN)->first();
        $operator  = User::berperan(User::ROLE_OPERATOR)->first();

        if ($pelanggan->isEmpty() || ! $admin) {
            $this->command?->warn('OrderDemoSeeder dilewati: jalankan UserSeeder lebih dulu.');
            return;
        }

        /*
         | Kategori dicari lewat slug, dan boleh tidak ada.
         |
         | pluck, bukan findOrFail: seeder ini harus tetap jalan walau
         | CatalogSeeder belum dijalankan. Kalau kategorinya tidak ada,
         | service_category_id-nya null — dan itu sah, karena kolomnya
         | nullable dan snapshot-nya sudah lengkap.
         */
        $kategori = ServiceCategory::pluck('id', 'slug');
        $resep    = $this->resepBarang();

        /*
         | Sembilan pesanan. Tiap baris:
         | [pelanggan ke-n, resep barang, berhenti di mana, berapa hari lalu]
         */
        $rencana = [
            [0, ['buku-a5'],                'menunggu_konfirmasi', 10],
            [1, ['kartu-nama'],             'menunggu_dp',          9],
            [2, ['banner'],                 'antrian_produksi',     8],
            [0, ['buku-a4', 'kartu-nama'],  'produksi',             7],
            [1, ['kartu-nama'],             'menunggu_pelunasan',   6],
            [2, ['buku-a5'],                'siap_kirim',           5],
            [0, ['banner', 'buku-a5'],      'siap_dikemas',         5],
            [1, ['buku-a4'],                'dikirim',              4],
            [2, ['buku-a5'],                'selesai_return',       3],
        ];

        foreach ($rencana as [$indexPelanggan, $kodeBarang, $sampai, $hariLalu]) {

            $user = $pelanggan[$indexPelanggan % $pelanggan->count()];
            $saat = Carbon::now()->subDays($hariLalu)->setTime(9, 15);

            $order = $this->buatPesanan($user, $kodeBarang, $resep, $kategori, $saat);

            $this->jalankanAlur($order, $sampai, $saat, $admin, $operator, $user);
        }

        $this->command?->info('OrderDemoSeeder: 9 pesanan contoh dibuat.');
    }

    /*
    |--------------------------------------------------------------------------
    | Resep barang — hasil uji PricingService
    |--------------------------------------------------------------------------
    */

    /** @return array<string, array<string, mixed>> */
    private function resepBarang(): array
    {
        return [
            'buku-a5' => [
                'slug'             => 'cetak-buku',
                'category_name'    => 'Cetak Buku',
                'pricing_mode'     => 'per_halaman',
                'base_price'       => 250,
                'unit_label'       => 'eksemplar',
                'quantity'         => 50,
                'pages'            => 150,
                'unit_price'       => 47750,
                'discount_percent' => 5,
                'discount_amount'  => 119375,
                'line_total'       => 2268125,
                'notes'            => 'Modul kuliah semester ganjil. Mohon hasil jilid rapi.',
                'options'          => [
                    ['Ukuran',     'A5 (14,8 x 21 cm)',           'multiply', 1.0],
                    ['Kertas Isi', 'HVS 80gr',                    'add_unit', 15],
                    ['Cover',      'Soft Cover Art Carton 230gr', 'add_flat', 8000],
                    ['Jilid',      'Lem Panas',                   'add_flat', 0],
                ],
            ],

            'buku-a4' => [
                'slug'             => 'cetak-buku',
                'category_name'    => 'Cetak Buku',
                'pricing_mode'     => 'per_halaman',
                'base_price'       => 250,
                'unit_label'       => 'eksemplar',
                'quantity'         => 100,
                'pages'            => 300,
                'unit_price'       => 182700,
                'discount_percent' => 10,
                'discount_amount'  => 1827000,
                'line_total'       => 16443000,
                'notes'            => 'Buku panduan untuk pelatihan nasional.',
                'options'          => [
                    ['Ukuran',     'A4 (21 x 29,7 cm)', 'multiply', 1.4],
                    ['Kertas Isi', 'Book Paper 57gr',   'add_unit', 35],
                    ['Cover',      'Hard Cover',        'add_flat', 45000],
                    ['Jilid',      'Jahit Benang',      'add_flat', 12000],
                ],
            ],

            'banner' => [
                'slug'             => 'banner-spanduk',
                'category_name'    => 'Banner & Spanduk',
                'pricing_mode'     => 'per_luas',
                'base_price'       => 28000,
                'unit_label'       => 'lembar',
                'quantity'         => 1,
                'width_cm'         => 100,
                'height_cm'        => 200,
                'unit_price'       => 71000,
                'discount_percent' => 0,
                'discount_amount'  => 0,
                'line_total'       => 71000,
                'notes'            => 'Banner acara wisuda, dipasang outdoor.',
                'options'          => [
                    ['Bahan',     'Flexi Korea 440gr', 'add_unit', 5000],
                    ['Finishing', 'Mata Ayam 4 sudut', 'add_flat', 5000],
                ],
            ],

            'kartu-nama' => [
                'slug'             => 'kartu-nama',
                'category_name'    => 'Kartu Nama',
                'pricing_mode'     => 'per_satuan',
                'base_price'       => 32000,
                'unit_label'       => 'box (100 pcs)',
                'quantity'         => 5,
                'unit_price'       => 131200,
                'discount_percent' => 0,
                'discount_amount'  => 0,
                'line_total'       => 656000,
                'notes'            => null,
                'options'          => [
                    ['Sisi Cetak', '2 sisi',            'multiply', 1.6],
                    ['Kertas',     'Art Carton 310gr',  'add_unit', 25000],
                    ['Finishing',  'Spot UV satu sisi', 'add_flat', 25000],
                ],
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Pembuatan pesanan
    |--------------------------------------------------------------------------
    */

    private function buatPesanan(
        User $user,
        array $kodeBarang,
        array $resep,
        $kategori,
        Carbon $saat
    ): Order {
        $subtotal = 0;

        foreach ($kodeBarang as $kode) {
            $subtotal += $resep[$kode]['line_total'];
        }

        // Ongkir tidak dihitung sistem; di seeder dipatok angka wajar.
        $ongkir = 45000;
        $total  = $subtotal + $ongkir;

        $order = Order::create([
            'user_id'          => $user->id,
            'status'           => Order::STATUS_DRAFT,
            'subtotal'         => $subtotal,
            'shipping_cost'    => $ongkir,
            'total'            => $total,
            'dp_amount'        => 0,
            'recipient_name'   => $user->name,
            'recipient_phone'  => $user->phone,
            'shipping_address' => $user->address,
            'notes'            => 'Pesanan contoh dari seeder demo.',
            'created_at'       => $saat,
            'updated_at'       => $saat,
        ]);

        foreach ($kodeBarang as $kode) {
            $b = $resep[$kode];

            $item = $order->items()->create([
                'service_category_id' => $kategori[$b['slug']] ?? null,
                'category_name'       => $b['category_name'],
                'pricing_mode'        => $b['pricing_mode'],
                'base_price'          => $b['base_price'],
                'unit_label'          => $b['unit_label'],
                'quantity'            => $b['quantity'],
                'pages'               => $b['pages']     ?? null,
                'width_cm'            => $b['width_cm']  ?? null,
                'height_cm'           => $b['height_cm'] ?? null,
                'unit_price'          => $b['unit_price'],
                'discount_percent'    => $b['discount_percent'],
                'discount_amount'     => $b['discount_amount'],
                'line_total'          => $b['line_total'],
                'notes'               => $b['notes'],
            ]);

            foreach ($b['options'] as [$grup, $nilai, $jenis, $besar]) {
                $item->options()->create([
                    'group_name'     => $grup,
                    'value_name'     => $nilai,
                    'modifier_type'  => $jenis,
                    'modifier_value' => $besar,
                ]);
            }
        }

        OrderStatusLog::create([
            'order_id'   => $order->id,
            'changed_by' => $user->id,
            'to_status'  => Order::STATUS_DRAFT,
            'note'       => 'Pesanan dibuat.',
            'created_at' => $saat,
        ]);

        return $order;
    }

    /*
    |--------------------------------------------------------------------------
    | Menjalankan pesanan sampai titik tertentu
    |--------------------------------------------------------------------------
    |
    | Status diubah LANGSUNG di sini, tidak lewat OrderWorkflowService.
    |
    | Itu memang bertentangan dengan aturan "semua perpindahan lewat
    | transition()" — dan pengecualiannya sengaja, dengan alasan yang jelas:
    | seeder menyusun keadaan masa lalu dengan waktu yang dikarang
    | (submitted_at sepuluh hari lalu, tahap selesai tujuh hari lalu).
    | transition() selalu memakai now(), jadi seluruh riwayat akan bertumpuk
    | di detik yang sama dan timeline pelacakan jadi tidak masuk akal.
    |
    | Aturan itu berlaku untuk kode yang melayani permintaan pengguna. Seeder
    | bukan salah satunya.
    */
    private function jalankanAlur(
        Order $order,
        string $sampai,
        Carbon $saat,
        User $admin,
        ?User $operator,
        User $user
    ): void {
        $jam = $saat->copy();

        // --- Dikirim pelanggan ---
        $jam->addHours(1);
        $this->pindah($order, Order::STATUS_MENUNGGU_KONFIRMASI, $user,
            'Pesanan dikirim pelanggan.', $jam);
        $order->update(['submitted_at' => $jam]);

        if ($sampai === 'menunggu_konfirmasi') {
            return;
        }

        /*
         * Disetujui admin. DP 50% dari total.
         *
         * round($total * 0.5, 2) — rumus yang sama persis dengan
         * Admin\OrderController::konfirmasi(). Ditulis ulang di sini dan bukan
         * memanggil controller, karena controller membaca auth()->id() dan
         * mengembalikan redirect; keduanya tidak ada artinya di dalam seeder.
         */
        $jam->addHours(3);
        $order->update(['dp_amount' => round((float) $order->total * 0.5, 2)]);
        $this->pindah($order, Order::STATUS_MENUNGGU_DP, $admin,
            'Pesanan dikonfirmasi Admin. DP ditetapkan sebesar 50%.', $jam);

        // --- Bukti DP diunggah pelanggan ---
        $jam->addHours(5);
        $buktiDp = $this->buatPembayaran($order, Payment::TYPE_DP, $order->dp_amount, $user, $jam);

        if ($sampai === 'menunggu_dp') {
            // Dibiarkan berstatus 'menunggu' supaya admin bisa memverifikasinya
            // sendiri dan melihat empat baris tahap produksi terbentuk.
            return;
        }

        // --- DP diverifikasi: tahap produksi dibuat, pesanan masuk antrian ---
        $jam->addHours(2);
        $this->verifikasi($buktiDp, $admin, $jam);
        $order->productionStages()->createMany(ProductionStage::template());
        $this->pindah($order, Order::STATUS_ANTRIAN_PRODUKSI, $admin,
            'Pembayaran DP berhasil diverifikasi Admin. '
            . 'Pesanan masuk antrian produksi dan empat tahap kerjanya dibuat.', $jam);

        if ($sampai === 'antrian_produksi') {
            return;
        }

        $tahap = $order->productionStages()->urut()->get();

        // --- Produksi berjalan: pracetak selesai, cetak sedang jalan ---
        $jam->addHours(14);
        $this->pindah($order, Order::STATUS_PRODUKSI, $operator,
            'Produksi dimulai pada tahap Pracetak.', $jam->copy()->subHours(3));
        $this->selesaikan($tahap[0], $operator, $jam, 3,
            'Proof disetujui pelanggan lewat WhatsApp.');

        $jam->addHours(4);
        $tahap[1]->update([
            'status'      => ProductionStage::STATUS_BERJALAN,
            'operator_id' => $operator?->id,
            'started_at'  => $jam,
            'updated_at'  => $jam,
        ]);

        if ($sampai === 'produksi') {
            return;
        }

        // --- Sisa tahap diselesaikan ---
        $jam->addHours(9);
        $this->selesaikan($tahap[1], $operator, $jam, 9, null);

        $jam->addHours(7);
        $this->selesaikan($tahap[2], $operator, $jam, 6,
            'Laminasi doff, potong rapi. Dua eksemplar disisihkan sebagai sampel.');

        $jam->addHours(3);
        $this->selesaikan($tahap[3], $operator, $jam, 2, 'Lolos pemeriksaan akhir.');

        $this->pindah($order, Order::STATUS_MENUNGGU_PELUNASAN, $operator,
            'Seluruh tahap produksi selesai. Menunggu pelunasan dari pelanggan.', $jam);

        // --- Bukti pelunasan diunggah pelanggan ---
        $jam->addHours(14);
        $buktiLunas = $this->buatPembayaran(
            $order, Payment::TYPE_PELUNASAN, $order->sisaPelunasan(), $user, $jam
        );

        if ($sampai === 'menunggu_pelunasan') {
            // Dibiarkan 'menunggu' supaya admin bisa memverifikasinya sendiri
            // dan melihat pesanan pindah ke Siap Dikirim.
            return;
        }

        // --- Pelunasan diverifikasi ---
        $jam->addHours(6);
        $this->verifikasi($buktiLunas, $admin, $jam);
        $this->pindah($order, Order::STATUS_SIAP_KIRIM, $admin,
            'Pelunasan berhasil diverifikasi Admin. Pesanan siap dikemas dan dikirim.', $jam);

        if ($sampai === 'siap_kirim') {
            return;
        }

        // --- Paket dikemas, surat jalan dibuat, resi belum ada ---
        $jam->addHours(4);
        $kiriman = $order->shipments()->create([
            'courier'    => 'JNE',
            'status'     => Shipment::STATUS_DISIAPKAN,
            'note'       => '1 dus, 12 kg. Mohon jangan ditumpuk.',
            'created_at' => $jam,
            'updated_at' => $jam,
        ]);

        OrderStatusLog::create([
            'order_id'    => $order->id,
            'changed_by'  => $admin->id,
            'from_status' => Order::STATUS_SIAP_KIRIM,
            'to_status'   => Order::STATUS_SIAP_KIRIM,
            'note'        => 'Paket dikemas untuk pengiriman via JNE.',
            'created_at'  => $jam,
        ]);

        if ($sampai === 'siap_dikemas') {
            return;
        }

        // --- Diserahkan ke kurir ---
        $jam->addHours(6);
        $kiriman->update([
            'tracking_number' => 'JNE' . random_int(100000000, 999999999),
            'status'          => Shipment::STATUS_DIKIRIM,
            'shipped_at'      => $jam,
            'updated_at'      => $jam,
        ]);

        $this->pindah($order, Order::STATUS_DIKIRIM, $admin,
            'Paket diserahkan ke JNE. Nomor resi ' . $kiriman->tracking_number . '.', $jam);

        if ($sampai === 'dikirim') {
            return;
        }

        // --- Diterima pelanggan ---
        $jam->addDays(2);
        $kiriman->update([
            'status'       => Shipment::STATUS_DITERIMA,
            'delivered_at' => $jam,
            'updated_at'   => $jam,
        ]);

        $this->pindah($order, Order::STATUS_SELESAI, $user,
            'Barang dinyatakan diterima pelanggan.', $jam);
        $order->update(['completed_at' => $jam]);

        if ($sampai === 'selesai') {
            return;
        }

        // --- Pengajuan return, menunggu ditinjau ---
        $jam->addHours(8);
        OrderReturn::create([
            'order_id'    => $order->id,
            'user_id'     => $user->id,
            'reason'      => OrderReturn::REASON_CACAT_CETAK,
            'description' => 'Ada 12 eksemplar yang jilidannya lepas di bagian tengah, dan '
                             . '3 eksemplar halaman 40-48 tercetak terlalu tipis sampai '
                             . 'tulisannya sulit dibaca. Sisanya bagus.',
            'status'      => OrderReturn::STATUS_DIAJUKAN,
            'created_at'  => $jam,
            'updated_at'  => $jam,
        ]);

        OrderStatusLog::create([
            'order_id'    => $order->id,
            'changed_by'  => $user->id,
            'from_status' => Order::STATUS_SELESAI,
            'to_status'   => Order::STATUS_SELESAI,
            'note'        => 'Pelanggan mengajukan return: Hasil cetak cacat.',
            'created_at'  => $jam,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Pembantu
    |--------------------------------------------------------------------------
    */

    private function pindah(Order $order, string $tujuan, ?User $pelaku, string $catatan, Carbon $jam): void
    {
        $asal = $order->status;

        $order->update(['status' => $tujuan, 'updated_at' => $jam]);

        OrderStatusLog::create([
            'order_id'    => $order->id,
            'changed_by'  => $pelaku?->id,
            'from_status' => $asal,
            'to_status'   => $tujuan,
            'note'        => $catatan,
            'created_at'  => $jam,
        ]);
    }

    /**
     * Bukti transfer berstatus 'menunggu' — belum diverifikasi.
     */
    private function buatPembayaran(
        Order $order,
        string $jenis,
        $nominal,
        User $user,
        Carbon $jam
    ): Payment {
        return Payment::create([
            'order_id'      => $order->id,
            'type'          => $jenis,
            'amount'        => $nominal,
            'method'        => 'transfer',
            'bank_name'     => $jenis === Payment::TYPE_DP ? 'BCA' : 'Mandiri',
            'sender_name'   => $user->name,
            'transfer_date' => $jam->toDateString(),
            'status'        => Payment::STATUS_MENUNGGU,
            'created_at'    => $jam,
            'updated_at'    => $jam,
        ]);
    }

    private function verifikasi(Payment $payment, User $admin, Carbon $jam): void
    {
        $payment->update([
            'status'      => Payment::STATUS_DIVERIFIKASI,
            'verified_by' => $admin->id,
            'verified_at' => $jam,
            'updated_at'  => $jam,
        ]);
    }

    private function selesaikan(
        ProductionStage $tahap,
        ?User $operator,
        Carbon $selesai,
        int $lamaJam,
        ?string $catatan
    ): void {
        $tahap->update([
            'status'      => ProductionStage::STATUS_SELESAI,
            'operator_id' => $operator?->id,
            'started_at'  => $selesai->copy()->subHours($lamaJam),
            'finished_at' => $selesai,
            'note'        => $catatan,
            'updated_at'  => $selesai,
        ]);
    }
}
