<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| service_categories — Jenis layanan cetak
|--------------------------------------------------------------------------
|
| Satu baris = satu jenis cetakan yang dijual: "Cetak Buku", "Banner Flexi",
| "Kartu Nama", dan apa pun yang admin tambahkan nanti lewat web.
|
| Kolom terpenting di tabel ini adalah pricing_mode. Dialah yang memberitahu
| PricingService bagaimana harga dasar dikalikan:
|
|   per_satuan   -> dikali 1              (kartu nama, stiker, undangan)
|   per_halaman  -> dikali jumlah halaman (buku, modul, majalah)
|   per_luas     -> dikali luas m2        (banner, poster, spanduk)
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();

            // Penentu cara hitung. Disimpan varchar, bukan tipe enum PostgreSQL,
            // supaya menambah mode baru nanti tidak butuh migrasi khusus.
            $table->string('pricing_mode', 20);

            // Arti harga ini mengikuti pricing_mode:
            // per_halaman -> harga per halaman, per_luas -> harga per m2,
            // per_satuan  -> harga per satuan jadi.
            $table->decimal('base_price', 12, 2);

            // Kata satuan yang ditampilkan ke pelanggan: "eksemplar", "lembar",
            // "box (100 pcs)". Murni untuk tampilan, tidak ikut dihitung.
            $table->string('unit_label', 30)->default('pcs');

            $table->unsignedInteger('min_quantity')->default(1);

            // Warna aksen kartu di halaman katalog, diambil dari palet tema.
            $table->string('accent_color', 7)->default('#FF5CA8');

            // Dipakai untuk menonaktifkan layanan tanpa menghapusnya. Menghapus
            // kategori akan ikut menghapus semua grup dan nilai opsinya.
            $table->boolean('is_active')->default(true);

            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            // Halaman katalog selalu bertanya "yang aktif saja, urut tampilan".
            // Indeks gabungan ini melayani persis pertanyaan itu.
            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_categories');
    }
};
