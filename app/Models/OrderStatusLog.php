<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris riwayat perpindahan status. Catatan sejarah, tidak pernah diubah.
 *
 * Hanya ditulis oleh OrderWorkflowService::transition() di Tahap 11.
 * Controller tidak pernah membuat baris di sini secara langsung — itu aturan
 * yang menjaga agar timeline selalu utuh.
 *
 * @property int    $id
 * @property int    $order_id
 * @property int|null $changed_by
 * @property string|null $from_status
 * @property string $to_status
 * @property string|null $note
 */
class OrderStatusLog extends Model
{
    /**
     * Tabelnya memang tidak punya kolom updated_at.
     *
     * Tanpa baris ini, Eloquent akan mencoba mengisi updated_at saat
     * menyimpan dan PostgreSQL menolak dengan "column updated_at does not
     * exist". Menyetelnya null memberi tahu Eloquent bahwa kolom itu
     * tidak ada, sementara created_at tetap diisi otomatis.
     *
     * Ini juga pernyataan niat: baris log tidak pernah diperbarui.
     */
    public const UPDATED_AT = null;

    protected $fillable = [
        'order_id',
        'changed_by',
        'from_status',
        'to_status',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Siapa yang mengubah. Null berarti perubahan dilakukan sistem, atau
     * akun pelakunya sudah dihapus.
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /** "Administrator" / "Sistem" — untuk ditulis di timeline. */
    public function labelPelaku(): string
    {
        return $this->changedBy?->name ?? 'Sistem';
    }

    public function labelStatus(): string
    {
        return Order::STATUS_LABEL[$this->to_status] ?? $this->to_status;
    }

    public function warnaStatus(): string
    {
        return Order::STATUS_WARNA[$this->to_status] ?? 'abu';
    }
}
