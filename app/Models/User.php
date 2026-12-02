<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Pengguna PraroroBall. Tiga peran dalam satu tabel.
 *
 * @property int    $id
 * @property string $name
 * @property string $email
 * @property string $role
 * @property string|null $phone
 * @property string|null $address
 */
class User extends Authenticatable
{
    use Notifiable;

    /*
    |--------------------------------------------------------------------------
    | Tiga peran
    |--------------------------------------------------------------------------
    |
    | Satu tabel untuk ketiganya, dibedakan kolom role. Alternatifnya adalah
    | tiga tabel terpisah (admins, operators, customers), tapi itu berarti
    | tiga sistem login, tiga tabel sesi, dan order_status_logs tidak bisa
    | menunjuk "siapa yang mengubah" dengan satu foreign key.
    |
    */
    public const ROLE_ADMIN    = 'admin';
    public const ROLE_OPERATOR = 'operator';
    public const ROLE_CUSTOMER = 'customer';

    public const ROLE_LABEL = [
        self::ROLE_ADMIN    => 'Administrator',
        self::ROLE_OPERATOR => 'Operator Produksi',
        self::ROLE_CUSTOMER => 'Pelanggan',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'address',
    ];

    /**
     * Kolom yang tidak pernah ikut saat model diubah jadi array atau JSON.
     * Tanpa ini, satu kecerobohan di view bisa menampilkan hash password.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Perhatikan 'password' => 'hashed'.
     *
     * Cast ini membuat Eloquent meng-hash otomatis setiap kali kolom password
     * diisi. Jadi di RegisterController nanti cukup:
     *
     *     User::create(['password' => $request->password, ...]);
     *
     * tanpa Hash::make(). Dan kalau Anda tetap menulis Hash::make(), Laravel
     * cukup pintar untuk tidak meng-hash dua kali — dia mengenali string yang
     * sudah berbentuk hash bcrypt.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest();
    }

    /*
    |--------------------------------------------------------------------------
    | Peran
    |--------------------------------------------------------------------------
    */

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isOperator(): bool
    {
        return $this->role === self::ROLE_OPERATOR;
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    /**
     * Cocok dengan salah satu peran yang disebutkan.
     *
     * Inilah yang dipanggil RoleMiddleware di Tahap 6, sehingga route bisa
     * ditulis ->middleware('role:admin,operator') untuk halaman yang boleh
     * dilihat keduanya.
     */
    public function punyaPeran(string ...$peran): bool
    {
        return in_array($this->role, $peran, true);
    }

    public function labelPeran(): string
    {
        return self::ROLE_LABEL[$this->role] ?? $this->role;
    }

    public function scopeBerperan(Builder $query, string $peran): Builder
    {
        return $query->where('role', $peran);
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class)->terbaru();
    }

    /*
    |--------------------------------------------------------------------------
    | Keranjang
    |--------------------------------------------------------------------------
    */

    /**
     * Keranjang milik pengguna ini, atau null kalau belum punya.
     *
     * Keranjang bukan tabel tersendiri — dia adalah pesanan berstatus draft.
     * Indeks unik parsial di migration menjamin jumlahnya tidak pernah lebih
     * dari satu, jadi first() di sini aman tanpa pengurutan apa pun.
     */
    public function keranjang(): ?Order
    {
        return $this->orders()
            ->where('status', Order::STATUS_DRAFT)
            ->first();
    }
}
