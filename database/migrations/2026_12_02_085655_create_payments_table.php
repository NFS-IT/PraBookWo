    <?php

    use Illuminate\Database\Migrations\Migration;
    use Illuminate\Database\Schema\Blueprint;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Schema;

    /*
    |--------------------------------------------------------------------------
    | payments — Bukti transfer dan verifikasinya
    |--------------------------------------------------------------------------
    |
    | Tahap 4 dari tujuh tahap wajib. Satu baris = satu bukti transfer yang
    | diunggah pelanggan.
    |
    | TABEL INILAH SUMBER KEBENARAN SOAL UANG MASUK
    |
    | Ingat, orders.dp_amount hanya menyimpan nominal yang DITAGIHKAN. Berapa
    | yang benar-benar sudah masuk dihitung dari sini:
    |
    |   SUM(amount) WHERE status = 'diverifikasi'
    |
    | Kenapa tidak disimpan sebagai kolom orders.paid_amount: kolom semacam itu
    | harus diperbarui setiap kali ada verifikasi, penolakan, atau pembatalan.
    | Satu jalur kode yang lupa memperbaruinya dan angkanya langsung bohong,
    | tanpa ada error apa pun yang muncul.
    |
    | SATU PESANAN BISA PUNYA BANYAK BARIS BERSTATUS 'menunggu'
    |
    | Itu wajar: bukti pertama buram, pelanggan unggah ulang. Yang TIDAK boleh
    | adalah dua bukti terverifikasi untuk jenis yang sama — itu artinya satu
    | DP tercatat masuk dua kali. Indeks parsial di bawah yang menjaganya.
    |
    */

    return new class extends Migration
    {
        public function up(): void
        {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();

                $table->foreignId('order_id')->constrained()->cascadeOnDelete();

                // dp | pelunasan
                $table->string('type', 15);

                $table->decimal('amount', 14, 2);

                // transfer | tunai — disiapkan kalau nanti ada bayar di tempat.
                $table->string('method', 20)->default('transfer');

                // Data yang diketik pelanggan saat mengunggah bukti. Dipakai admin
                // untuk mencocokkan dengan mutasi rekening.
                $table->string('bank_name', 50)->nullable();
                $table->string('sender_name')->nullable();
                $table->date('transfer_date')->nullable();

                $table->string('proof_path')->nullable();

                // menunggu | diverifikasi | ditolak
                $table->string('status', 20)->default('menunggu');

                $table->foreignId('verified_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->timestamp('verified_at')->nullable();

                // Alasan penolakan, dibaca pelanggan. "Nominal tidak sesuai",
                // "bukti tidak terbaca".
                $table->text('note')->nullable();

                $table->timestamps();

                $table->index(['order_id', 'type']);
                $table->index(['status', 'created_at']);
            });

            /*
            |----------------------------------------------------------------------
            | Indeks unik parsial — satu verifikasi per jenis pembayaran
            |----------------------------------------------------------------------
            |
            | "Pasangan (order_id, type) harus unik, TAPI hanya di antara baris
            | berstatus diverifikasi."
            |
            | Akibatnya:
            |   dua bukti DP menunggu          -> boleh
            |   satu DP + satu pelunasan verif -> boleh, jenisnya beda
            |   dua DP terverifikasi           -> ditolak database
            |
            | Yang dicegah adalah kekeliruan manusia: admin membuka dua tab berisi
            | dua bukti DP dari pesanan yang sama, lalu menekan Verifikasi di
            | kedua-duanya. Tanpa indeks ini, pesanan tercatat menerima DP dua kali
            | dan laporan kas langsung salah, tanpa satu pun pesan error.
            |
            */
            DB::statement(
                "CREATE UNIQUE INDEX payments_satu_verifikasi_per_jenis
                ON payments (order_id, type)
                WHERE status = 'diverifikasi'"
            );
        }

        public function down(): void
        {
            Schema::dropIfExists('payments');
        }
    };
