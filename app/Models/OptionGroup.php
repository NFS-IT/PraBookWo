<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kelompok pilihan milik satu kategori: "Ukuran", "Kertas Isi", "Cover".
 *
 * Model ini sengaja tipis. Dia tidak tahu apa-apa soal harga — tugasnya
 * cuma mengelompokkan dan mengurutkan. Harga ada di OptionValue.
 *
 * Posisinya di tengah rantai: kategori -> GRUP -> nilai. Karena itu dia
 * punya dua relasi berlawanan arah, belongsTo ke atas dan hasMany ke bawah.
 *
 * @property int    $id
 * @property int    $service_category_id
 * @property string $name
 * @property string|null $help_text
 * @property bool   $is_required
 */
class OptionGroup extends Model
{
    protected $fillable = [
        'service_category_id',
        'name',
        'help_text',
        'is_required',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'sort_order'  => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    |
    | Dua arah dari satu hubungan yang sama. Kenapa perlu ditulis dua-duanya:
    |
    |   $kategori->optionGroups   "grup apa saja milik kategori ini"
    |   $grup->serviceCategory    "grup ini milik kategori mana"
    |
    | Laravel tidak menyimpulkan satu dari yang lain. Masing-masing menghasilkan
    | query yang berbeda arah, jadi keduanya harus dideklarasikan sendiri.
    |
    */

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    /**
     * Hanya nilai yang aktif. Nilai nonaktif tetap ada di database karena
     * pesanan lama mungkin memakainya, tapi tidak boleh muncul di form baru.
     */
    public function optionValues(): HasMany
    {
        return $this->hasMany(OptionValue::class)
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('name');
    }

    /**
     * Semua nilai termasuk yang nonaktif. Dipakai panel admin, yang memang
     * perlu melihat dan mengaktifkan kembali yang sudah dimatikan.
     */
    public function semuaOptionValues(): HasMany
    {
        return $this->hasMany(OptionValue::class)
                    ->orderBy('sort_order')
                    ->orderBy('name');
    }

    /*
    |--------------------------------------------------------------------------
    | Scope & bantuan
    |--------------------------------------------------------------------------
    */

    public function scopeUrut(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Nilai yang tercentang saat form pertama dibuka.
     *
     * Dipakai kalkulator estimasi supaya sudah menampilkan angka sebelum
     * pelanggan menyentuh apa pun. Kalau tidak ada yang ditandai default,
     * pilihan pertama yang dipakai.
     *
     * Catatan: firstWhere() bekerja pada koleksi yang sudah dimuat, bukan
     * query baru. Jadi aman dipanggil di dalam perulangan Blade SELAMA
     * relasinya sudah di-eager load dengan with('optionGroups.optionValues').
     */
    public function nilaiDefault(): ?OptionValue
    {
        return $this->optionValues->firstWhere('is_default', true)
            ?? $this->optionValues->first();
    }
}
