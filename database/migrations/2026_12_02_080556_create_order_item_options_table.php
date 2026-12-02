<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| order_item_options — Opsi yang dipilih untuk satu item
|--------------------------------------------------------------------------
|
| Satu baris = satu pilihan. Buku dengan Ukuran A5 + Kertas HVS 80gr +
| Soft Cover menghasilkan tiga baris di sini, semuanya menunjuk ke satu
| order_item.
|
| Sama seperti order_items, isinya snapshot. Bahkan lebih penting lagi:
| di sinilah modifier_type dan modifier_value dibekukan. Kalau admin suatu
| saat memperbaiki harga "HVS 80gr" dari 15 jadi 20, atau menyadari
| "Hard Cover" seharusnya add_flat bukan add_unit, nota lama tidak ikut
| berubah — angkanya sudah tercetak di sini.
|
| Dengan empat kolom ini, nota pesanan bisa dicetak ulang bertahun-tahun
| kemudian dan hasilnya tetap sama persis, walaupun seluruh katalog sudah
| dirombak total atau dihapus.
|
| CATATAN DESAIN
|
| Tabel ini mirip tabel pivot (menghubungkan order_items dan option_values),
| tapi SENGAJA tidak diperlakukan sebagai pivot belongsToMany. Alasannya,
| pivot Laravel mengambil nama dan nilai dari tabel aslinya — persis yang
| ingin kita hindari. Jadi dia dibuat sebagai model biasa dengan relasi
| hasMany, dan option_value_id cuma jadi jejak, bukan sumber data.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_item_options', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();

            // Jejak ke katalog. Boleh hilang; data aslinya sudah disalin.
            $table->foreignId('option_value_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete();

            // Snapshot. Keempatnya cukup untuk mencetak ulang nota.
            $table->string('group_name');
            $table->string('value_name');
            $table->string('modifier_type', 10);
            $table->decimal('modifier_value', 12, 4);

            $table->timestamps();

            $table->index('order_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_options');
    }
};
