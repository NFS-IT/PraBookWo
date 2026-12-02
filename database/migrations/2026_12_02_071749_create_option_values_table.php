<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| option_values — Pilihan yang bisa diklik pelanggan, berikut efek harganya
|--------------------------------------------------------------------------
|
| Contoh isi untuk grup "Kertas Isi" milik kategori "Cetak Buku":
|
|   name            modifier_type   modifier_value
|   HVS 70gr        add_unit        0
|   HVS 80gr        add_unit        15
|   Book Paper      add_unit        35
|
| Tiga jenis modifier, dan perbedaannya menentukan benar atau salahnya nota:
|
|   add_unit   Ditambahkan ke harga dasar SEBELUM dikali halaman/luas.
|              Untuk hal yang jumlahnya ikut banyak: kertas, tinta, bahan.
|              "HVS 80gr +15" pada buku 150 halaman menambah Rp 2.250.
|
|   add_flat   Ditambahkan SESUDAH dikali, sekali saja per item.
|              Untuk hal yang jumlahnya tetap: cover, finishing, mata ayam.
|              "Hard Cover +45.000" menambah Rp 45.000, berapa pun halamannya.
|
|   multiply   Mengalikan hasil akhir.
|              Untuk hal yang menaikkan harga secara proporsional: ukuran,
|              jumlah sisi cetak. "A4 x1.4" menaikkan seluruhnya 40%.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('option_values', function (Blueprint $table) {
            $table->id();

            $table->foreignId('option_group_id')
                  ->constrained()
                  ->cascadeOnDelete();

            $table->string('name');

            $table->string('modifier_type', 10);

            // 4 angka di belakang koma. Dua di antaranya wajib untuk pengali
            // seperti 1.4 atau 1.25; empat memberi ruang untuk 1.0625 dan
            // sejenisnya tanpa pembulatan yang merusak total.
            $table->decimal('modifier_value', 12, 4)->default(0);

            // Pilihan yang tercentang saat form pertama dibuka. Penting supaya
            // kalkulator estimasi sudah menunjukkan angka sebelum pelanggan
            // menyentuh apa pun.
            $table->boolean('is_default')->default(false);

            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['option_group_id', 'sort_order']);
            $table->unique(['option_group_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('option_values');
    }
};
