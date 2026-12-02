<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu tahap produksi untuk satu pesanan.
 *
 * Empat baris dibuat sekaligus saat DP diverifikasi, lewat template() di
 * bagian bawah file.
 *
 * @property int    $id
 * @property int    $order_id
 * @property string $stage
 * @property string $status
 * @property int    $sort_order
 */
class ProductionStage extends Model
{
    public const STAGE_PRACETAK  = 'pracetak';
    public const STAGE_CETAK     = 'cetak';
    public const STAGE_FINISHING = 'finishing';
    public const STAGE_QC        = 'qc';

    /** Urutannya menentukan sort_order sekaligus urutan tampil di papan kerja. */
    public const STAGE_URUT = [
        self::STAGE_PRACETAK,
        self::STAGE_CETAK,
        self::STAGE_FINISHING,
        self::STAGE_QC,
    ];

    public const STAGE_LABEL = [
        self::STAGE_PRACETAK  => 'Pracetak',
        self::STAGE_CETAK     => 'Cetak',
        self::STAGE_FINISHING => 'Finishing',
        self::STAGE_QC        => 'Quality Control',
    ];

    public const STAGE_KETERANGAN = [
        self::STAGE_PRACETAK  => 'Menyiapkan berkas, proof, dan pelat cetak',
        self::STAGE_CETAK     => 'Mesin cetak berjalan',
        self::STAGE_FINISHING => 'Potong, jilid, laminasi, finishing lain',
        self::STAGE_QC        => 'Pemeriksaan akhir sebelum dikemas',
    ];

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_BERJALAN = 'berjalan';
    public const STATUS_SELESAI  = 'selesai';

    public const STATUS_LABEL = [
        self::STATUS_MENUNGGU => 'Menunggu',
        self::STATUS_BERJALAN => 'Berjalan',
        self::STATUS_SELESAI  => 'Selesai',
    ];

    public const STATUS_WARNA = [
        self::STATUS_MENUNGGU => 'abu',
        self::STATUS_BERJALAN => 'ungu',
        self::STATUS_SELESAI  => 'cyan',
    ];

    protected $fillable = [
        'order_id',
        'stage',
        'status',
        'operator_id',
        'started_at',
        'finished_at',
        'note',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'started_at'  => 'datetime',
            'finished_at' => 'datetime',
            'sort_order'  => 'integer',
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

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    */

    public function scopeUrut(Builder $query): Builder
    {
        return $query->orderBy('sort_order');
    }

    public function scopeBelumSelesai(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_SELESAI);
    }

    /*
    |--------------------------------------------------------------------------
    | Keadaan
    |--------------------------------------------------------------------------
    */

    public function isSelesai(): bool
    {
        return $this->status === self::STATUS_SELESAI;
    }

    public function isBerjalan(): bool
    {
        return $this->status === self::STATUS_BERJALAN;
    }

    public function labelTahap(): string
    {
        return self::STAGE_LABEL[$this->stage] ?? $this->stage;
    }

    public function labelStatus(): string
    {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }

    public function warnaStatus(): string
    {
        return self::STATUS_WARNA[$this->status] ?? 'abu';
    }

    /** "3 jam 20 menit" atau null kalau belum selesai. */
    public function durasi(): ?string
    {
        if (! $this->started_at || ! $this->finished_at) {
            return null;
        }

        return $this->started_at->diffForHumans($this->finished_at, [
            'parts' => 2,
            'short' => false,
            'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Pembuatan massal
    |--------------------------------------------------------------------------
    */

    /**
     * Empat baris tahap produksi untuk satu pesanan baru.
     *
     * Dipakai begini saat DP diverifikasi:
     *
     *     $order->productionStages()->createMany(ProductionStage::template());
     *
     * Ditaruh di sini, bukan di controller, karena daftar tahap adalah
     * pengetahuan milik model ini. Kalau suatu saat PraroroBall menambah
     * tahap "Packing" di antara QC dan pengiriman, satu-satunya yang perlu
     * diubah adalah konstanta STAGE_URUT di atas — method ini ikut benar
     * dengan sendirinya.
     */
    public static function template(): array
    {
        $baris = [];

        foreach (self::STAGE_URUT as $i => $stage) {
            $baris[] = [
                'stage'      => $stage,
                'status'     => self::STATUS_MENUNGGU,
                'sort_order' => $i + 1,
            ];
        }

        return $baris;
    }
}
