<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| order_items — Barang yang dipesan
|--------------------------------------------------------------------------
|
| Satu baris = satu jenis cetakan dalam sebuah pesanan. Pesanan berisi
| "50 buku + 2 banner + 5 box kartu nama" punya tiga baris di sini.
|
| INILAH TABEL YANG MENJELASKAN KENAPA PROJECT INI PUNYA "SNAPSHOT"
|
| Perhatikan: tabel ini menyimpan category_name, pricing_mode, base_price,
| dan unit_label — padahal keempatnya sudah ada di service_categories dan
| bisa diambil lewat foreign key. Pengulangan itu disengaja.
|
| Bayangkan tanpa snapshot. Pelanggan memesan buku Januari seharga Rp 250
| per halaman. Maret, admin menaikkan harga jadi Rp 300. Kalau nota Januari
| membaca harga lewat relasi, nota itu ikut berubah jadi Rp 300 — padahal
| pelanggannya sudah membayar Rp 250 dan uangnya sudah masuk. Riwayat
| transaksi jadi berbohong.
|
| Lebih buruk lagi kalau admin MENGHAPUS kategori "Cetak Buku". Dengan
| relasi saja, nota lama kehilangan namanya sama sekali.
|
| Karena itu: foreign key-nya nullable dan memakai nullOnDelete(). Kategori
| boleh hilang, nota tetap utuh dan tetap bisa dicetak.
|
| Aturan umumnya: data master boleh berubah, dokumen transaksi tidak.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            /*
            | nullable + nullOnDelete: kalau kategorinya dihapus admin, kolom ini
            | jadi NULL dan barisnya tetap hidup. Bandingkan dengan order_id di
            | atas yang cascadeOnDelete — pesanan dihapus, itemnya memang harus
            | ikut hilang karena tidak punya arti sendiri.
            |
            | Dua perilaku berbeda di satu tabel, dan keduanya disengaja.
            */
            $table->foreignId('service_category_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete();

            /*
            |------------------------------------------------------------------
            | SNAPSHOT katalog — salinan beku saat pesanan dibuat
            |------------------------------------------------------------------
            */
            $table->string('category_name');
            $table->string('pricing_mode', 20);
            $table->decimal('base_price', 12, 2);
            $table->string('unit_label', 30);

            /*
            |------------------------------------------------------------------
            | Spesifikasi yang diisi pelanggan
            |------------------------------------------------------------------
            |
            | pages, width_cm, dan height_cm nullable karena tidak semua mode
            | memakainya. Buku mengisi pages; banner mengisi width_cm dan
            | height_cm; kartu nama tidak mengisi satu pun.
            |
            | Alternatifnya adalah tiga tabel terpisah per mode. Itu lebih
            | "rapi" secara teori tapi membuat satu pesanan berisi buku dan
            | banner jadi mimpi buruk untuk di-query.
            */
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('pages')->nullable();
            $table->decimal('width_cm', 8, 2)->nullable();
            $table->decimal('height_cm', 8, 2)->nullable();

            /*
            |------------------------------------------------------------------
            | Hasil hitungan PricingService — juga snapshot
            |------------------------------------------------------------------
            |
            | Kenapa disimpan, bukan dihitung ulang saat ditampilkan:
            | menghitung ulang berarti membaca katalog hari ini, dan katalog
            | hari ini bukan katalog saat pesanan dibuat. Sama persis dengan
            | alasan snapshot di atas.
            |
            | discount_percent disimpan di samping discount_amount supaya nota
            | bisa menulis "Diskon volume 10% (-Rp 1.827.000)" tanpa menebak
            | persentasenya dari pembagian.
            */
            $table->decimal('unit_price', 14, 2);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2);

            // Berkas desain dari pelanggan, disimpan di storage/app/public.
            $table->string('design_file_path')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index('order_id');

            // "berapa banyak pesanan buku bulan ini" — rekap per kategori.
            $table->index('service_category_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
