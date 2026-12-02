<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Satu pesanan, dari keranjang sampai selesai.
 *
 * Model ini memegang daftar resmi status beserta label dan warnanya. Dia
 * TIDAK memegang aturan perpindahan status — itu tugas OrderWorkflowService
 * di Tahap 11. Di sini cuma "status apa saja yang ada", di sana "boleh
 * pindah dari mana ke mana".
 *
 * @property int    $id
 * @property string $order_code
 * @property int    $user_id
 * @property string $status
 * @property string $subtotal
 * @property string $shipping_cost
 * @property string $total
 * @property string $dp_amount
 */
class Order extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Sebelas status
    |--------------------------------------------------------------------------
    |
    | Urutannya sengaja ditulis sesuai urutan kejadian, bukan abjad. Baca dari
    | atas ke bawah dan Anda membaca perjalanan satu pesanan.
    |
    | Tujuh tahap wajib dari spesifikasi tugas terpetakan begini:
    |
    |   Registrasi           -> bukan status pesanan, melainkan pendaftaran akun
    |   Pemesanan            -> draft, menunggu_konfirmasi
    |   Konsultasi           -> konsultasi
    |   Pembayaran DP        -> menunggu_dp
    |   Produksi             -> antrian_produksi, produksi
    |   Pembayaran Pelunasan -> menunggu_pelunasan
    |   Pengiriman           -> siap_kirim, dikirim, selesai
    |   Return               -> tabel order_returns, bukan status pesanan
    |
    */
    public const STATUS_DRAFT               = 'draft';
    public const STATUS_MENUNGGU_KONFIRMASI = 'menunggu_konfirmasi';
    public const STATUS_KONSULTASI          = 'konsultasi';
    public const STATUS_MENUNGGU_DP         = 'menunggu_dp';
    public const STATUS_ANTRIAN_PRODUKSI    = 'antrian_produksi';
    public const STATUS_PRODUKSI            = 'produksi';
    public const STATUS_MENUNGGU_PELUNASAN  = 'menunggu_pelunasan';
    public const STATUS_SIAP_KIRIM          = 'siap_kirim';
    public const STATUS_DIKIRIM             = 'dikirim';
    public const STATUS_SELESAI             = 'selesai';
    public const STATUS_DIBATALKAN          = 'dibatalkan';

    /** Yang dibaca pelanggan di halaman pelacakan. */
    public const STATUS_LABEL = [
        self::STATUS_DRAFT               => 'Keranjang',
        self::STATUS_MENUNGGU_KONFIRMASI => 'Menunggu Konfirmasi',
        self::STATUS_KONSULTASI          => 'Konsultasi',
        self::STATUS_MENUNGGU_DP         => 'Menunggu Pembayaran DP',
        self::STATUS_ANTRIAN_PRODUKSI    => 'Antrian Produksi',
        self::STATUS_PRODUKSI            => 'Sedang Diproduksi',
        self::STATUS_MENUNGGU_PELUNASAN  => 'Menunggu Pelunasan',
        self::STATUS_SIAP_KIRIM          => 'Siap Dikirim',
        self::STATUS_DIKIRIM             => 'Dalam Pengiriman',
        self::STATUS_SELESAI             => 'Selesai',
        self::STATUS_DIBATALKAN          => 'Dibatalkan',
    ];

    /*
    | Warna lencana status, diambil dari palet tema. Dipetakan menurut ARTI,
    | bukan sekadar supaya berwarna-warni:
    |
    |   peach  = bola ada di tangan pelanggan (harus bayar / harus konfirmasi)
    |   ungu   = bola ada di tangan PraroroBall (sedang dikerjakan)
    |   cyan   = beres, tidak ada yang perlu dilakukan siapa pun
    |   merah  = berhenti
    |   abu    = belum mulai
    |
    | Pelanggan jadi bisa tahu "ini giliran saya" cuma dari warnanya.
    */
    public const STATUS_WARNA = [
        self::STATUS_DRAFT               => 'abu',
        self::STATUS_MENUNGGU_KONFIRMASI => 'ungu',
        self::STATUS_KONSULTASI          => 'ungu',
        self::STATUS_MENUNGGU_DP         => 'peach',
        self::STATUS_ANTRIAN_PRODUKSI    => 'ungu',
        self::STATUS_PRODUKSI            => 'ungu',
        self::STATUS_MENUNGGU_PELUNASAN  => 'peach',
        self::STATUS_SIAP_KIRIM          => 'cyan',
        self::STATUS_DIKIRIM             => 'cyan',
        self::STATUS_SELESAI             => 'cyan',
        self::STATUS_DIBATALKAN          => 'merah',
    ];

    /** Status yang masih boleh dibatalkan pelanggan sendiri. */
    public const BOLEH_DIBATALKAN = [
        self::STATUS_DRAFT,
        self::STATUS_MENUNGGU_KONFIRMASI,
        self::STATUS_KONSULTASI,
        self::STATUS_MENUNGGU_DP,
    ];

    protected $fillable = [
        'order_code',
        'user_id',
        'status',
        'subtotal',
        'shipping_cost',
        'total',
        'dp_amount',
        'recipient_name',
        'recipient_phone',
        'shipping_address',
        'notes',
        'admin_notes',
        'submitted_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal'      => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'total'         => 'decimal:2',
            'dp_amount'     => 'decimal:2',
            'submitted_at'  => 'datetime',
            'completed_at'  => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Kode pesanan otomatis
    |--------------------------------------------------------------------------
    |
    | booted() adalah tempat memasang pendengar peristiwa Eloquent. Yang di
    | bawah ini berjalan tepat SEBELUM baris disimpan pertama kali.
    |
    | Kenapa di sini, bukan di controller: pesanan bisa dibuat dari beberapa
    | tempat — controller keranjang, seeder, tinker, nanti mungkin impor data.
    | Kalau pembuatan kode ditaruh di controller, setiap tempat baru harus
    | ingat memanggilnya. Di sini, tidak mungkin ada pesanan tanpa kode.
    |
    | Perulangan do-while menangani tabrakan. kode_pesanan() memakai 4 digit
    | acak, jadi di hari yang sama peluang tabrakan ada 1:10.000 per pesanan —
    | kecil, tapi bukan nol, dan kolomnya unique. Tanpa perulangan ini,
    | pelanggan yang apes akan melihat halaman error 500 saat memesan.
    |
    */
    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (blank($order->order_code)) {
                do {
                    $kode = kode_pesanan();
                } while (static::where('order_code', $kode)->exists());

                $order->order_code = $kode;
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Timeline pelacakan. Urut lama ke baru, seperti cara orang membaca. */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('created_at');
    }

        /** Semua bukti transfer, termasuk yang ditolak. Terbaru dulu. */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    public function productionStages(): HasMany
    {
        return $this->hasMany(ProductionStage::class)->orderBy('sort_order');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class)->latest();
    }

    /**
     * Pengiriman terakhir saja.
     *
     * latestOfMany() membuat relasi hasOne dari sekumpulan hasMany. Gunanya
     * supaya halaman pelacakan bisa menulis $order->shipmentTerakhir?->resi
     * tanpa memuat seluruh riwayat pengiriman, dan tanpa N+1 karena relasi
     * ini bisa ikut with().
     */
    public function shipmentTerakhir(): HasOne
    {
        return $this->hasOne(Shipment::class)->latestOfMany();
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class)->latest();
    }

    /** Pengajuan return. Jamak karena cetak ulang bisa bermasalah lagi. */
    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class)->latest();
    }

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    */

    public function scopeMilik(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public function scopeBerstatus(Builder $query, string ...$status): Builder
    {
        return $query->whereIn('status', $status);
    }

    /** Semua pesanan yang sudah dikirim pelanggan — bukan keranjang. */
    public function scopeSudahDikirim(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_DRAFT);
    }

    /*
    |--------------------------------------------------------------------------
    | Status
    |--------------------------------------------------------------------------
    */

    public function labelStatus(): string
    {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }

    public function warnaStatus(): string
    {
        return self::STATUS_WARNA[$this->status] ?? 'abu';
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isSelesai(): bool
    {
        return $this->status === self::STATUS_SELESAI;
    }

    public function bolehDibatalkan(): bool
    {
        return in_array($this->status, self::BOLEH_DIBATALKAN, true);
    }

    /*
    |--------------------------------------------------------------------------
    | Uang
    |--------------------------------------------------------------------------
    */

    /**
     * Sisa yang harus dibayar setelah DP, yaitu tagihan pelunasan.
     *
     * Dihitung dari total dikurangi dp_amount, BUKAN dari total dikurangi
     * yang sudah dibayar. Bedanya: ini angka tagihan, bukan angka kas.
     * Berapa yang betul-betul sudah masuk dihitung dari tabel payments
     * di Tahap 4.
     */
    public function sisaPelunasan(): float
    {
        return max(0, (float) $this->total - (float) $this->dp_amount);
    }

        /**
     * Uang yang BENAR-BENAR sudah masuk, dihitung dari tabel payments.
     *
     * Bandingkan dengan sisaPelunasan() di atas:
     *
     *   sisaPelunasan()  = total - dp_amount          -> angka TAGIHAN
     *   sisaTagihan()    = total - totalDibayar()     -> angka KAS
     *
     * Yang pertama menjawab "nanti harus bayar berapa lagi". Yang kedua
     * menjawab "sekarang kurang berapa". Keduanya sama hasilnya kalau DP
     * sudah diverifikasi dan pelunasan belum, tapi berbeda kalau DP masih
     * menunggu verifikasi — dan beda itulah yang penting.
     */
    public function totalDibayar(): float
    {
        return (float) $this->payments()->diverifikasi()->sum('amount');
    }

    public function sisaTagihan(): float
    {
        return max(0, (float) $this->total - $this->totalDibayar());
    }

    /** Bukti terverifikasi untuk satu jenis pembayaran, atau null. */
    public function pembayaranTerverifikasi(string $type): ?Payment
    {
        return $this->payments()->diverifikasi()->berjenis($type)->first();
    }

    public function dpSudahDiverifikasi(): bool
    {
        return $this->pembayaranTerverifikasi(Payment::TYPE_DP) !== null;
    }

    public function lunas(): bool
    {
        return $this->sisaTagihan() <= 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Produksi
    |--------------------------------------------------------------------------
    */

    /**
     * Apakah keempat tahap produksi sudah selesai.
     *
     * Perhatikan dua hal:
     *
     * 1. Memakai $this->productionStages (properti, bukan method), supaya
     *    ikut memanfaatkan eager load kalau pemanggilnya sudah with().
     *
     * 2. isNotEmpty() di depan itu penting. Tanpa itu, pesanan yang belum
     *    punya satu pun baris tahap akan dianggap "semua tahapnya selesai" —
     *    karena secara logika, semua anggota himpunan kosong memenuhi syarat
     *    apa pun. Akibatnya pesanan yang bahkan belum mulai dicetak langsung
     *    melompat ke menunggu_pelunasan.
     */
    public function produksiSelesai(): bool
    {
        $tahap = $this->productionStages;

        return $tahap->isNotEmpty()
            && $tahap->every(fn (ProductionStage $t) => $t->isSelesai());
    }

    /** Tahap yang sedang dikerjakan, untuk ditampilkan di pelacakan. */
    public function tahapBerjalan(): ?ProductionStage
    {
        return $this->productionStages
            ->firstWhere('status', ProductionStage::STATUS_BERJALAN);
    }

    /** Jumlah baris item. Dipakai badge keranjang di navigasi. */
    public function jumlahItem(): int
    {
        return $this->items()->count();
    }

    public function getRouteKeyName(): string
    {
        return 'order_code';
    }
}
