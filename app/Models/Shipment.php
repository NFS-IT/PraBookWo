<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu pengiriman. Biasanya satu per pesanan, tapi bisa lebih kalau ada
 * return yang diputuskan cetak ulang.
 *
 * @property int    $id
 * @property int    $order_id
 * @property string $courier
 * @property string|null $tracking_number
 * @property string $status
 */
class Shipment extends Model
{
    public const STATUS_DISIAPKAN = 'disiapkan';
    public const STATUS_DIKIRIM   = 'dikirim';
    public const STATUS_DITERIMA  = 'diterima';

    public const STATUS_LABEL = [
        self::STATUS_DISIAPKAN => 'Sedang Dikemas',
        self::STATUS_DIKIRIM   => 'Dalam Perjalanan',
        self::STATUS_DITERIMA  => 'Sudah Diterima',
    ];

    public const STATUS_WARNA = [
        self::STATUS_DISIAPKAN => 'ungu',
        self::STATUS_DIKIRIM   => 'cyan',
        self::STATUS_DITERIMA  => 'cyan',
    ];

    /** Pilihan kurir di form admin. Bukan konstanta mati — admin boleh mengetik lain. */
    public const KURIR_UMUM = [
        'JNE', 'J&T Express', 'SiCepat', 'POS Indonesia',
        'Kurir Internal', 'Ambil Sendiri',
    ];

    protected $fillable = [
        'order_id',
        'courier',
        'tracking_number',
        'status',
        'shipped_at',
        'delivered_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'shipped_at'   => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function labelStatus(): string
    {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }

    public function warnaStatus(): string
    {
        return self::STATUS_WARNA[$this->status] ?? 'abu';
    }

    public function sudahDikirim(): bool
    {
        return in_array($this->status, [self::STATUS_DIKIRIM, self::STATUS_DITERIMA], true);
    }

    /** "Ambil Sendiri" tidak punya resi, dan itu wajar. */
    public function butuhResi(): bool
    {
        return $this->courier !== 'Ambil Sendiri';
    }
}
