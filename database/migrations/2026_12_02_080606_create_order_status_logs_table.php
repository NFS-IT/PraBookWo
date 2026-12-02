<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| order_status_logs — Riwayat perpindahan status
|--------------------------------------------------------------------------
|
| Satu baris = satu perpindahan status. Ditulis HANYA oleh
| OrderWorkflowService::transition(), tidak pernah oleh controller langsung.
|
| Tabel inilah sumber data halaman pelacakan pesanan. Timeline yang dilihat
| pelanggan ("Pesanan dibuat -> DP diverifikasi -> Sedang dicetak") bukan
| hasil tebakan dari kolom status, melainkan pembacaan baris-baris di sini
| secara berurutan.
|
| CATATAN: TABEL INI TIDAK PUNYA updated_at
|
| Log itu catatan sejarah. Begitu ditulis, tidak boleh diubah. Jadi hanya
| ada created_at. Model-nya nanti menyatakan const UPDATED_AT = null supaya
| Eloquent tidak mencari kolom yang memang tidak ada.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            /*
            | Siapa yang mengubah. Nullable karena sebagian perpindahan
            | dilakukan sistem, bukan manusia — misalnya status otomatis
            | berubah jadi 'menunggu_pelunasan' begitu produksi ditandai
            | selesai.
            |
            | constrained('users') ditulis eksplisit karena nama kolomnya
            | 'changed_by', bukan 'user_id'. Laravel tidak bisa menebak tabel
            | tujuannya dari nama seperti itu.
            |
            | nullOnDelete, bukan cascade: akun admin yang dihapus tidak boleh
            | menghapus riwayat pesanan pelanggan.
            */
            $table->foreignId('changed_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            // NULL hanya pada baris pertama, saat pesanan baru lahir.
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);

            // "DP sebesar Rp 1.200.000 diverifikasi", "Dibatalkan atas
            // permintaan pelanggan". Yang dibaca pelanggan di timeline.
            $table->text('note')->nullable();

            // Sengaja hanya created_at. Lihat catatan di atas.
            $table->timestamp('created_at')->nullable();

            // Timeline selalu dibaca "milik pesanan ini, urut waktu".
            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_logs');
    }
};
