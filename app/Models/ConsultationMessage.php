<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu pesan di dalam utas konsultasi.
 *
 * Model ini melakukan sesuatu yang belum pernah kita pakai: MEMPERBARUI
 * INDUKNYA SENDIRI setiap kali baris baru lahir. Lihat booted() di bawah.
 *
 * @property int      $id
 * @property int      $consultation_id
 * @property int|null $user_id
 * @property string   $body
 */
class ConsultationMessage extends Model
{
    protected $fillable = [
        'consultation_id',
        'user_id',
        'body',
        'attachment_path',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Anak yang memperbarui induknya
    |--------------------------------------------------------------------------
    |
    | Setiap pesan baru melakukan dua hal pada utas induknya:
    |
    |   1. menyegarkan last_message_at, supaya daftar konsultasi bisa diurut
    |      tanpa menoleh ke tabel ini
    |   2. memindahkan status, supaya admin tahu utas mana yang menunggu
    |
    | Kenapa di sini, bukan di controller:
    |
    | Pesan dibuat dari beberapa tempat berbeda — pelanggan membuka utas baru,
    | pelanggan membalas, admin membalas, dan nanti mungkin sistem menyisipkan
    | catatan otomatis. Kalau pembaruan induk ditaruh di controller, keempat
    | tempat itu harus ingat melakukannya dengan cara yang sama persis. Satu
    | yang lupa, dan daftar konsultasi admin diam-diam salah urut atau ada utas
    | yang tidak pernah muncul di antrian.
    |
    | Di sini, mustahil ada pesan yang tidak memperbarui induknya.
    |
    | CATATAN SOAL QUERY
    |
    | dariAdmin() membaca $this->user, yang berarti satu query tambahan setiap
    | pesan dibuat. Untuk satu pesan itu murah. Tapi JANGAN panggil dariAdmin()
    | di dalam perulangan Blade tanpa with('messages.user') — di situ dia jadi
    | N+1 yang sesungguhnya.
    |
    */
    protected static function booted(): void
    {
        static::created(function (ConsultationMessage $pesan) {
            $pesan->consultation->update([
                'last_message_at' => $pesan->created_at,
                'status'          => $pesan->dariAdmin()
                    ? Consultation::STATUS_DIJAWAB
                    : Consultation::STATUS_TERBUKA,
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    /** Pengirim. Null kalau akunnya sudah dihapus. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Pengirim
    |--------------------------------------------------------------------------
    */

    /**
     * Apakah pesan ini datang dari pihak PraroroBall.
     *
     * Disimpulkan dari peran pengirim, tidak disimpan sebagai kolom. Kalau
     * disimpan, akan ada dua sumber kebenaran: kolom ini dan users.role.
     * Suatu saat seorang operator dipromosikan jadi admin, dan kolom lama
     * di ribuan baris pesan langsung berbohong.
     *
     * Operator ikut dihitung sebagai pihak PraroroBall karena dia juga bisa
     * menjawab pertanyaan teknis soal produksi.
     */
    public function dariAdmin(): bool
    {
        return (bool) $this->user?->punyaPeran(
            User::ROLE_ADMIN,
            User::ROLE_OPERATOR
        );
    }

    /** "Administrator", "Dewi Larasati", atau "Pengguna Terhapus". */
    public function labelPengirim(): string
    {
        return $this->user?->name ?? 'Pengguna Terhapus';
    }

    public function sudahDibaca(): bool
    {
        return $this->read_at !== null;
    }

    public function urlLampiran(): ?string
    {
        return $this->attachment_path
            ? asset('storage/' . $this->attachment_path)
            : null;
    }
}
