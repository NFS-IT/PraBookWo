<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| option_groups — Kelompok pilihan milik satu kategori
|--------------------------------------------------------------------------
|
| Contoh isi untuk kategori "Cetak Buku":
|   Ukuran | Kertas Isi | Cover
|
| Grup sendiri tidak punya harga. Harga ada di nilai-nilainya (option_values).
| Grup hanya mengatur: namanya apa, wajib dipilih atau tidak, dan urutan
| tampilnya di form pemesanan.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('option_groups', function (Blueprint $table) {
            $table->id();

            // constrained() menebak sendiri bahwa kolom service_category_id
            // menunjuk ke service_categories.id — nama kolomnya yang jadi petunjuk.
            //
            // cascadeOnDelete(): hapus kategori -> grupnya ikut terhapus.
            // Kita tetap lebih memilih is_active = false daripada menghapus,
            // tapi kalau admin memang menghapus, tidak boleh ada grup yatim.
            $table->foreignId('service_category_id')
                  ->constrained()
                  ->cascadeOnDelete();

            $table->string('name');

            // Keterangan kecil di bawah label, misal "Ukuran jadi setelah dipotong".
            $table->string('help_text')->nullable();

            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['service_category_id', 'sort_order']);

            // Satu kategori tidak boleh punya dua grup bernama "Ukuran".
            // Tanpa ini, form pemesanan akan menampilkan dua dropdown kembar
            // dan harganya dihitung dua kali.
            $table->unique(['service_category_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('option_groups');
    }
};
