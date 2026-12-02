<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| consultation_messages — Isi percakapan
|--------------------------------------------------------------------------
|
| Satu baris = satu pesan dari pelanggan atau dari admin.
|
| Tidak ada kolom "pengirim adalah admin atau pelanggan". Itu disimpulkan
| dari user_id -> users.role saat menampilkan. Menyimpannya dua kali berarti
| dua sumber kebenaran, dan yang satu pasti akan basi.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultation_messages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();

            // nullOnDelete: akun admin dihapus, percakapannya tetap terbaca.
            $table->foreignId('user_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete();

            $table->text('body');

            // Lampiran: contoh desain, foto acuan warna, dan sejenisnya.
            $table->string('attachment_path')->nullable();

            // Penanda "sudah dibaca lawan bicara". Dipakai lencana jumlah
            // pesan belum dibaca di navigasi.
            $table->timestamp('read_at')->nullable();

            $table->timestamps();

            // Percakapan selalu dibaca "milik utas ini, urut waktu".
            $table->index(['consultation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_messages');
    }
};
