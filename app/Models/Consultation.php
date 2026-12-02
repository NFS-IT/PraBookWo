<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Satu utas tanya jawab antara pelanggan dan admin.
 *
 * Tahap 3 dari tujuh tahap wajib. Punya dua wajah:
 *
 *   order_id terisi -> konsultasi tentang pesanan tertentu
 *   order_id null   -> pertanyaan umum, sebelum ada pesanan sama sekali
 *
 * @property int      $id
 * @property int|null $order_id
 * @property int      $user_id
 * @property string   $subject
 * @property string   $status
 */
class Consultation extends Model
{
    /*
    | Status utas, dan siapa yang sedang ditunggu:
    |
    |   terbuka -> pelanggan sudah bicara, admin belum membalas
    |   dijawab -> admin sudah membalas, bola di pelanggan
    |   selesai -> ditutup, tidak ada yang perlu bertindak
    |
    | Perpindahan antara terbuka dan dijawab TIDAK diurus controller.
    | ConsultationMessage yang mengurusnya sendiri lewat event created.
    */
    public const STATUS_TERBUKA = 'terbuka';
    public const STATUS_DIJAWAB = 'dijawab';
    public const STATUS_SELESAI = 'selesai';

    public const STATUS_LABEL = [
        self::STATUS_TERBUKA => 'Menunggu Balasan Admin',
        self::STATUS_DIJAWAB => 'Sudah Dibalas',
        self::STATUS_SELESAI => 'Selesai',
    ];

    public const STATUS_WARNA = [
        self::STATUS_TERBUKA => 'peach',
        self::STATUS_DIJAWAB => 'cyan',
        self::STATUS_SELESAI => 'abu',
    ];

    protected $fillable = [
        'order_id',
        'user_id',
        'subject',
        'status',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */

    /** Boleh null — konsultasi umum tidak terikat pesanan mana pun. */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Percakapan, urut lama ke baru — seperti cara orang membacanya. */
    public function messages(): HasMany
    {
        return $this->hasMany(ConsultationMessage::class)->orderBy('created_at');
    }

    /** Pesan terakhir saja, untuk cuplikan di daftar konsultasi. */
    public function pesanTerakhir(): HasOne
    {
        return $this->hasOne(ConsultationMessage::class)->latestOfMany();
    }

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    */

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_SELESAI);
    }

    /** Antrian admin: utas yang pelanggannya sedang menunggu balasan. */
    public function scopePerluDijawab(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_TERBUKA);
    }

    /** Yang paling baru ada kegiatannya di atas. */
    public function scopeTerbaru(Builder $query): Builder
    {
        return $query->orderByDesc('last_message_at')->orderByDesc('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Keadaan
    |--------------------------------------------------------------------------
    */

    /** Pertanyaan umum, bukan tentang pesanan tertentu. */
    public function isUmum(): bool
    {
        return $this->order_id === null;
    }

    public function isSelesai(): bool
    {
        return $this->status === self::STATUS_SELESAI;
    }

    public function labelStatus(): string
    {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }

    public function warnaStatus(): string
    {
        return self::STATUS_WARNA[$this->status] ?? 'abu';
    }

    /**
     * Jumlah pesan yang belum dibaca oleh pengguna ini.
     *
     * "Belum dibaca" artinya: dikirim orang lain, dan read_at masih kosong.
     * Dipakai lencana angka di navigasi.
     */
    public function belumDibacaOleh(User $user): int
    {
        return $this->messages()
            ->whereNull('read_at')
            ->where('user_id', '!=', $user->id)
            ->count();
    }
}
