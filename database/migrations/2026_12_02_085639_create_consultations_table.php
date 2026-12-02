<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| consultations — Utas tanya jawab
|--------------------------------------------------------------------------
|
| Tahap 3 dari tujuh tahap wajib. Satu baris = satu utas percakapan antara
| pelanggan dan admin. Isi percakapannya ada di consultation_messages.
|
| Dipisah jadi dua tabel, bukan satu, karena satu utas berisi banyak pesan
| dan statusnya melekat pada utas, bukan pada tiap pesan.
|
| order_id BOLEH NULL. Konsultasi punya dua wajah:
|
|   terkait pesanan  -> "spesifikasi buku saya sudah benar belum?"
|   tanya umum       -> "bisa cetak undangan hard cover tidak?"
|
| Yang kedua terjadi sebelum ada pesanan sama sekali, jadi memaksa order_id
| wajib diisi akan mematikan separuh gunanya.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                  ->nullable()
                  ->constrained()
                  ->cascadeOnDelete();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('subject');

            // terbuka | dijawab | selesai — konstanta ada di Model Consultation.
            $table->string('status', 20)->default('terbuka');

            /*
            | Waktu pesan terakhir, disalin ke sini setiap ada pesan baru.
            |
            | Gunanya murni untuk pengurutan. Daftar konsultasi admin ingin
            | menampilkan "yang paling baru ada balasannya di atas". Tanpa
            | kolom ini, setiap baris daftar harus menoleh ke tabel pesan
            | untuk mencari MAX(created_at) — N+1 yang tidak perlu.
            |
            | Diisi Model ConsultationMessage lewat event created, jadi tidak
            | ada controller yang bisa lupa memperbaruinya.
            */
            $table->timestamp('last_message_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'last_message_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultations');
    }
};
