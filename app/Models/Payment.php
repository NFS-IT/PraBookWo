<?php

    namespace App\Models;

    use Illuminate\Database\Eloquent\Builder;
    use Illuminate\Database\Eloquent\Model;
    use Illuminate\Database\Eloquent\Relations\BelongsTo;

    /**
     * Satu bukti transfer yang diunggah pelanggan, berikut hasil verifikasinya.
     *
     * Tabel ini adalah sumber kebenaran soal uang masuk. Order::totalDibayar()
     * menjumlahkan baris-baris di sini yang berstatus diverifikasi; tidak ada
     * kolom "sudah dibayar" di tabel orders.
     *
     * @property int    $id
     * @property int    $order_id
     * @property string $type
     * @property string $amount
     * @property string $status
     */
    class Payment extends Model
    {
        public const TYPE_DP        = 'dp';
        public const TYPE_PELUNASAN = 'pelunasan';

        public const TYPE_LABEL = [
            self::TYPE_DP        => 'Uang Muka (DP)',
            self::TYPE_PELUNASAN => 'Pelunasan',
        ];

        public const STATUS_MENUNGGU     = 'menunggu';
        public const STATUS_DIVERIFIKASI = 'diverifikasi';
        public const STATUS_DITOLAK      = 'ditolak';

        public const STATUS_LABEL = [
            self::STATUS_MENUNGGU     => 'Menunggu Verifikasi',
            self::STATUS_DIVERIFIKASI => 'Terverifikasi',
            self::STATUS_DITOLAK      => 'Ditolak',
        ];

        public const STATUS_WARNA = [
            self::STATUS_MENUNGGU     => 'peach',
            self::STATUS_DIVERIFIKASI => 'cyan',
            self::STATUS_DITOLAK      => 'merah',
        ];

        protected $fillable = [
            'order_id',
            'type',
            'amount',
            'method',
            'bank_name',
            'sender_name',
            'transfer_date',
            'proof_path',
            'status',
            'verified_by',
            'verified_at',
            'note',
        ];

        protected function casts(): array
        {
            return [
                'amount'        => 'decimal:2',
                'transfer_date' => 'date',
                'verified_at'   => 'datetime',
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Relasi
        |--------------------------------------------------------------------------
        */

        public function order(): BelongsTo
        {
            return $this->belongsTo(Order::class);
        }

        public function verifiedBy(): BelongsTo
        {
            return $this->belongsTo(User::class, 'verified_by');
        }

        /*
        |--------------------------------------------------------------------------
        | Scope
        |--------------------------------------------------------------------------
        |
        | Scope diverifikasi() dipakai di banyak tempat, termasuk di dalam
        | Order::totalDibayar(). Menulisnya sekali di sini berarti definisi
        | "uang yang sah" cuma ada di satu baris di seluruh project.
        |
        */

        public function scopeDiverifikasi(Builder $query): Builder
        {
            return $query->where('status', self::STATUS_DIVERIFIKASI);
        }

        public function scopeMenunggu(Builder $query): Builder
        {
            return $query->where('status', self::STATUS_MENUNGGU);
        }

        public function scopeBerjenis(Builder $query, string $type): Builder
        {
            return $query->where('type', $type);
        }

        /*
        |--------------------------------------------------------------------------
        | Keadaan
        |--------------------------------------------------------------------------
        */

        public function isDiverifikasi(): bool
        {
            return $this->status === self::STATUS_DIVERIFIKASI;
        }

        public function isMenunggu(): bool
        {
            return $this->status === self::STATUS_MENUNGGU;
        }

        public function isDp(): bool
        {
            return $this->type === self::TYPE_DP;
        }

        public function labelJenis(): string
        {
            return self::TYPE_LABEL[$this->type] ?? $this->type;
        }

        public function labelStatus(): string
        {
            return self::STATUS_LABEL[$this->status] ?? $this->status;
        }

        public function warnaStatus(): string
        {
            return self::STATUS_WARNA[$this->status] ?? 'abu';
        }

        /** URL publik bukti transfer, atau null kalau belum diunggah. */
        public function urlBukti(): ?string
        {
            return $this->proof_path ? asset('storage/' . $this->proof_path) : null;
        }
    }
