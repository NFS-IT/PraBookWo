<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu pengajuan return dari pelanggan.
 *
 * Diberi nama OrderReturn, bukan Return, karena "Return" adalah kata kunci
 * PHP — kelas bernama Return bahkan tidak bisa dideklarasikan.
 *
 * @property int    $id
 * @property int    $order_id
 * @property int    $user_id
 * @property string $reason
 * @property string $status
 * @property string|null $resolution
 */
class OrderReturn extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Alasan pengajuan
    |--------------------------------------------------------------------------
    |
    | Dibuat pilihan tetap, bukan isian bebas, supaya admin bisa merekap
    | "cacat cetak naik 30% bulan ini" — angka yang berguna untuk memperbaiki
    | proses produksi. Penjelasan bebasnya tetap ada di kolom description.
    |
    */
    public const REASON_CACAT_CETAK       = 'cacat_cetak';
    public const REASON_SALAH_SPESIFIKASI = 'salah_spesifikasi';
    public const REASON_RUSAK_PENGIRIMAN  = 'rusak_pengiriman';
    public const REASON_JUMLAH_KURANG     = 'jumlah_kurang';

    public const REASON_LABEL = [
        self::REASON_CACAT_CETAK       => 'Hasil cetak cacat',
        self::REASON_SALAH_SPESIFIKASI => 'Tidak sesuai spesifikasi pesanan',
        self::REASON_RUSAK_PENGIRIMAN  => 'Rusak dalam pengiriman',
        self::REASON_JUMLAH_KURANG     => 'Jumlah kurang dari pesanan',
    ];

    public const STATUS_DIAJUKAN  = 'diajukan';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK   = 'ditolak';
    public const STATUS_SELESAI   = 'selesai';

    public const STATUS_LABEL = [
        self::STATUS_DIAJUKAN  => 'Menunggu Peninjauan',
        self::STATUS_DISETUJUI => 'Disetujui',
        self::STATUS_DITOLAK   => 'Ditolak',
        self::STATUS_SELESAI   => 'Selesai Ditangani',
    ];

    public const STATUS_WARNA = [
        self::STATUS_DIAJUKAN  => 'peach',
        self::STATUS_DISETUJUI => 'ungu',
        self::STATUS_DITOLAK   => 'merah',
        self::STATUS_SELESAI   => 'cyan',
    ];

    /*
    | Dua keputusan yang bisa diambil admin, dan akibatnya ke status pesanan:
    |
    |   cetak_ulang -> pesanan kembali ke 'produksi', tahap produksi dibuat
    |                  ulang, nanti ada baris shipments kedua
    |   refund      -> pesanan tetap 'selesai', refund_amount diisi
    */
    public const RESOLUTION_CETAK_ULANG = 'cetak_ulang';
    public const RESOLUTION_REFUND      = 'refund';

    public const RESOLUTION_LABEL = [
        self::RESOLUTION_CETAK_ULANG => 'Cetak Ulang',
        self::RESOLUTION_REFUND      => 'Pengembalian Dana',
    ];

    protected $fillable = [
        'order_id',
        'user_id',
        'reason',
        'description',
        'photo_path',
        'status',
        'resolution',
        'refund_amount',
        'admin_note',
        'handled_by',
        'handled_at',
    ];

    protected function casts(): array
    {
        return [
            'refund_amount' => 'decimal:2',
            'handled_at'    => 'datetime',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    */

    public function scopePerluDitinjau(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DIAJUKAN);
    }

    /*
    |--------------------------------------------------------------------------
    | Keadaan
    |--------------------------------------------------------------------------
    */

    public function isDiajukan(): bool
    {
        return $this->status === self::STATUS_DIAJUKAN;
    }

    public function isCetakUlang(): bool
    {
        return $this->resolution === self::RESOLUTION_CETAK_ULANG;
    }

    public function labelAlasan(): string
    {
        return self::REASON_LABEL[$this->reason] ?? $this->reason;
    }

    public function labelStatus(): string
    {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }

    public function warnaStatus(): string
    {
        return self::STATUS_WARNA[$this->status] ?? 'abu';
    }

    public function labelKeputusan(): ?string
    {
        return $this->resolution
            ? (self::RESOLUTION_LABEL[$this->resolution] ?? $this->resolution)
            : null;
    }
}
