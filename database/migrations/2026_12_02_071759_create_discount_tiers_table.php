<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| discount_tiers — Tangga diskon volume
|--------------------------------------------------------------------------
|
| Berlaku umum untuk semua kategori, bukan per kategori. Dibaca dengan cara
| "ambil satu tangga tertinggi yang min_quantity-nya masih di bawah atau sama
| dengan jumlah pesanan":
|
|   min_quantity  percent
|             50     5.00
|            100    10.00
|            250    15.00
|            500    20.00
|
| Pesan 120 eksemplar -> tangga 100 yang kena -> 10%.
| Pesan 40 eksemplar  -> tidak ada tangga yang lolos -> 0%.
|
| Diskon dihitung per item, memakai jumlah item itu sendiri. Jadi 500 kartu
| nama tetap dapat 20% walau cuma satu dari tiga item dalam pesanan.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discount_tiers', function (Blueprint $table) {
            $table->id();

            // unique() mencegah dua tangga di ambang yang sama, yang akan bikin
            // hasil diskon bergantung urutan baris — bug yang sulit dilacak.
            $table->unsignedInteger('min_quantity')->unique();

            // 5,2 cukup untuk 0,00 sampai 999,99 persen. Validasi di form nanti
            // yang mengunci 0-100.
            $table->decimal('percent', 5, 2);

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discount_tiers');
    }
};
