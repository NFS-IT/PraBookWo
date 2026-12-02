<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| production_stages — Papan kerja operator
|--------------------------------------------------------------------------
|
| Tahap 5 dari tujuh tahap wajib. Empat baris dibuat sekaligus untuk setiap
| pesanan begitu DP-nya diverifikasi:
|
|   sort_order  stage       arti
|            1  pracetak    menyiapkan file, proof, pelat
|            2  cetak       mesin berjalan
|            3  finishing   potong, jilid, laminasi, mata ayam
|            4  qc          pemeriksaan akhir sebelum dikemas
|
| Pesanan dianggap "produksi selesai" ketika keempat barisnya berstatus
| selesai. Saat itulah status pesanan pindah ke menunggu_pelunasan.
|
| KENAPA TABEL, BUKAN SEKADAR KOLOM status DI orders
|
| Karena yang perlu dicatat bukan cuma "sampai mana", tapi juga siapa yang
| mengerjakan tiap tahap dan berapa lama. Dengan tabel ini, pertanyaan
| "rata-rata finishing butuh berapa jam" bisa dijawab satu query. Dengan
| satu kolom status, pertanyaan itu tidak bisa dijawab sama sekali.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_stages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            // pracetak | cetak | finishing | qc
            $table->string('stage', 20);

            // menunggu | berjalan | selesai
            $table->string('status', 20)->default('menunggu');

            // Operator yang mengerjakan. Nullable selama tahapnya belum
            // diambil siapa pun.
            $table->foreignId('operator_id')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();

            // "Kertas Book Paper habis, diganti HVS 80gr atas persetujuan
            // pelanggan" — catatan operator yang dibaca admin.
            $table->text('note')->nullable();

            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            /*
            | Satu pesanan tidak boleh punya dua baris "cetak".
            |
            | Ini unique BIASA, bukan parsial. Bedanya dengan dua indeks parsial
            | sebelumnya: di sana yang dibatasi hanya baris berstatus tertentu,
            | di sini semua baris. Memang begitu yang diinginkan — tahap cetak
            | cuma ada satu, apa pun statusnya.
            */
            $table->unique(['order_id', 'stage']);

            // Papan kerja operator: "semua tahap yang menunggu, urut tahapan".
            $table->index(['status', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_stages');
    }
};
