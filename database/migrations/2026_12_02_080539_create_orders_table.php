<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| orders — Induk transaksi
|--------------------------------------------------------------------------
|
| Satu baris = satu pesanan, dari keranjang sampai selesai. Tabel ini tidak
| menyimpan barang apa pun; barangnya ada di order_items. Yang disimpan di
| sini adalah hal-hal yang berlaku untuk seluruh pesanan: siapa pemesannya,
| statusnya di mana, total uangnya berapa, dan dikirim ke alamat mana.
|
| KERANJANG BELANJA ADA DI TABEL INI JUGA
|
| Tidak ada tabel "carts". Keranjang adalah baris orders berstatus 'draft'.
| Begitu pelanggan menekan "Kirim Pesanan", status yang sama berubah jadi
| 'menunggu_konfirmasi' — tidak ada data yang dipindah ke mana-mana.
|
| Aturan "satu pelanggan maksimal satu keranjang" ditegakkan indeks unik
| parsial di bagian bawah file, bukan oleh pengecekan di controller.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // "PRB-261202-4827". Dibuat otomatis oleh Model Order saat creating.
            $table->string('order_code', 20)->unique();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Daftar nilai sahnya ada di konstanta Model Order, bukan di sini.
            $table->string('status', 30)->default('draft');

            /*
            | Uang. Semuanya SNAPSHOT hasil hitungan PricingService, bukan
            | nilai hidup. Kalau admin menaikkan harga katalog besok, angka
            | di baris-baris ini tidak ikut berubah.
            |
            | 14,2 menampung sampai 999.999.999.999,99 — berlebihan untuk
            | percetakan, tapi tidak ada ruginya.
            */
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);

            /*
            | Nominal DP yang DITAGIHKAN, bukan yang sudah dibayar.
            |
            | Berapa yang sudah masuk tidak disimpan di sini; itu dihitung dari
            | tabel payments (Tahap 4) dengan menjumlahkan pembayaran berstatus
            | 'diverifikasi'. Menyimpan dua-duanya berarti dua sumber kebenaran
            | yang cepat atau lambat akan berselisih.
            */
            $table->decimal('dp_amount', 14, 2)->default(0);

            // Pengiriman. Kosong selama masih draft, diisi saat checkout.
            $table->string('recipient_name')->nullable();
            $table->string('recipient_phone', 25)->nullable();
            $table->text('shipping_address')->nullable();

            $table->text('notes')->nullable();        // dari pelanggan
            $table->text('admin_notes')->nullable();  // internal, tidak dilihat pelanggan

            /*
            | Dua penanda waktu turunan. Riwayat lengkapnya ada di
            | order_status_logs, tapi dua momen ini terlalu sering dipakai
            | untuk mengurutkan dan merekap sehingga disalin ke sini.
            |
            | Keduanya ditulis OrderWorkflowService pada saat yang sama dengan
            | penulisan log — satu tempat, jadi tidak bisa berselisih.
            */
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            // "pesanan saya, yang statusnya begini" — halaman riwayat pelanggan.
            $table->index(['user_id', 'status']);

            // "semua pesanan yang menunggu verifikasi DP" — dasbor admin.
            $table->index(['status', 'submitted_at']);
        });

        /*
        |----------------------------------------------------------------------
        | Indeks unik PARSIAL — satu keranjang per pelanggan
        |----------------------------------------------------------------------
        |
        | Blueprint Laravel tidak punya cara menulis indeks dengan klausa WHERE,
        | jadi bagian ini ditulis sebagai SQL mentah. Ini fitur PostgreSQL;
        | MySQL tidak punya padanannya.
        |
        | Bacanya: "user_id harus unik, TAPI hanya di antara baris berstatus
        | draft." Jadi:
        |
        |   draft kedua untuk pelanggan yang sama   -> ditolak database
        |   pesanan ke-50 yang sudah dikirim        -> bebas, berapa pun
        |
        | Kenapa di database dan bukan di controller: pelanggan yang menekan
        | tombol "Tambah ke Keranjang" dua kali dengan cepat bisa membuat dua
        | draft lewat dua request yang berjalan bersamaan. Pengecekan
        | "sudah punya draft belum" di PHP akan lolos dua-duanya, karena
        | keduanya mengecek sebelum salah satunya menyimpan. Database adalah
        | satu-satunya tempat yang bisa menjamin ini.
        |
        */
        DB::statement(
            "CREATE UNIQUE INDEX orders_satu_draft_per_user
             ON orders (user_id)
             WHERE status = 'draft'"
        );
    }

    public function down(): void
    {
        // Indeks ikut terhapus bersama tabelnya, tidak perlu dihapus terpisah.
        Schema::dropIfExists('orders');
    }
};
