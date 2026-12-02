<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| order_returns — Pengajuan return
|--------------------------------------------------------------------------
|
| Tahap 7, yang terakhir dari tujuh tahap wajib.
|
| NAMA TABELNYA BUKAN "returns"
|
| RETURN adalah kata kunci SQL. Tabel bernama "returns" memang masih bisa
| dibuat PostgreSQL, tapi setiap query yang menyebutnya harus memakai tanda
| kutip ganda, dan cepat atau lambat ada satu tempat yang lupa. Menamainya
| order_returns sejak awal menghindari seluruh masalah itu.
|
| DUA KEPUTUSAN YANG BISA DIAMBIL ADMIN
|
|   cetak_ulang -> status pesanan kembali ke 'produksi', tahap produksi
|                  dibuat ulang, nanti ada pengiriman kedua
|   refund      -> status pesanan tetap 'selesai', nominal pengembalian
|                  dicatat di refund_amount
|
| Keduanya ditangani OrderWorkflowService di Tahap 16, bukan di controller.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_returns', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            /*
            | Siapa yang mengajukan. Secara logika selalu sama dengan
            | orders.user_id, jadi terlihat seperti pengulangan.
            |
            | Tetap disimpan karena kueri "berapa return yang diajukan
            | pelanggan ini sepanjang tahun" jadi bisa dijawab tanpa join ke
            | orders — dan karena pengajuan return adalah tindakan yang
            | pelakunya layak dicatat tersendiri.
            */
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // cacat_cetak | salah_spesifikasi | rusak_pengiriman | jumlah_kurang
            $table->string('reason', 50);

            // Wajib diisi, tidak nullable. Alasan berupa pilihan saja tidak
            // cukup untuk admin memutuskan.
            $table->text('description');

            $table->string('photo_path')->nullable();

            // diajukan | disetujui | ditolak | selesai
            $table->string('status', 20)->default('diajukan');

            // cetak_ulang | refund. Nullable sampai admin memutuskan.
            $table->string('resolution', 20)->nullable();

            // Hanya terisi kalau resolution = refund.
            $table->decimal('refund_amount', 14, 2)->nullable();

            $table->text('admin_note')->nullable();

            $table->foreignId('handled_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            $table->timestamp('handled_at')->nullable();

            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_returns');
    }
};
