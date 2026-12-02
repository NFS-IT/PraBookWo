<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| shipments — Pengiriman
|--------------------------------------------------------------------------
|
| Tahap 6 dari tujuh tahap wajib.
|
| KENAPA TABEL TERPISAH, PADAHAL BIASANYA CUMA SATU PER PESANAN
|
| Karena bisa lebih dari satu. Pelanggan mengajukan return, admin menyetujui
| dengan keputusan cetak ulang, barang dikirim lagi — itu pengiriman kedua
| dengan nomor resi berbeda. Kalau courier dan tracking_number ditaruh
| sebagai kolom di orders, resi pertama akan ditimpa dan pelanggan kehilangan
| jejak kiriman yang pertama.
|
| Jadi relasinya hasMany, walaupun 95% pesanan cuma akan punya satu baris.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            // "JNE", "J&T", "Ambil Sendiri", "Kurir Internal"
            $table->string('courier', 50);

            // Nullable karena baris dibuat saat barang mulai dikemas,
            // sedangkan resi baru ada setelah diserahkan ke kurir.
            $table->string('tracking_number', 60)->nullable();

            // disiapkan | dikirim | diterima
            $table->string('status', 20)->default('disiapkan');

            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();

            $table->text('note')->nullable();

            $table->timestamps();

            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
