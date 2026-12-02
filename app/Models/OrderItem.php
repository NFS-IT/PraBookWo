<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu jenis cetakan di dalam sebuah pesanan.
 *
 * Perhatikan: hampir semua yang dibaca model ini berasal dari KOLOMNYA
 * SENDIRI, bukan dari relasi ke katalog. Itu inti dari pola snapshot.
 * serviceCategory() ada, tapi cuma dipakai untuk tautan "pesan lagi",
 * tidak pernah untuk membaca nama atau harga.
 *
 * @property int    $id
 * @property int    $order_id
 * @property int|null $service_category_id
 * @property string $category_name
 * @property string $pricing_mode
 * @property string $base_price
 * @property string $unit_label
 * @property int    $quantity
 * @property int|null $pages
 */
class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'service_category_id',
        'category_name',
        'pricing_mode',
        'base_price',
        'unit_label',
        'quantity',
        'pages',
        'width_cm',
        'height_cm',
        'unit_price',
        'discount_percent',
        'discount_amount',
        'line_total',
        'design_file_path',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity'         => 'integer',
            'pages'            => 'integer',
            'width_cm'         => 'decimal:2',
            'height_cm'        => 'decimal:2',
            'base_price'       => 'decimal:2',
            'unit_price'       => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'discount_amount'  => 'decimal:2',
            'line_total'       => 'decimal:2',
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

    /**
     * Kategori asalnya. BOLEH NULL — kategorinya mungkin sudah dihapus admin.
     *
     * Karena itu setiap pemakaian harus dijaga:
     *
     *     @if ($item->serviceCategory)
     *         <a href="...">Pesan lagi</a>
     *     @endif
     *
     * Jangan pernah menulis $item->serviceCategory->name untuk menampilkan
     * nama. Gunakan $item->category_name — kolom snapshotnya.
     */
    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(OrderItemOption::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Tampilan
    |--------------------------------------------------------------------------
    */

    /**
     * Ringkasan spesifikasi untuk satu baris nota:
     *
     *   buku        -> "150 halaman - 50 eksemplar"
     *   banner      -> "100 x 200 cm (2 m2) - 1 lembar"
     *   kartu nama  -> "5 box (100 pcs)"
     *
     * Membaca pricing_mode dari KOLOMNYA SENDIRI, bukan dari relasi. Jadi
     * nota tetap terbaca benar walaupun kategorinya sudah lenyap.
     */
    public function ringkasanSpesifikasi(): string
    {
        $bagian = [];

        if ($this->pricing_mode === ServiceCategory::MODE_HALAMAN && $this->pages) {
            $bagian[] = angka($this->pages) . ' halaman';
        }

        if ($this->pricing_mode === ServiceCategory::MODE_LUAS) {
            $luas = luas_m2($this->width_cm, $this->height_cm);
            $bagian[] = angka($this->width_cm) . ' x ' . angka($this->height_cm) . ' cm'
                      . ' (' . angka($luas, 2) . ' m2)';
        }

        $bagian[] = angka($this->quantity) . ' ' . $this->unit_label;

        return implode(' - ', $bagian);
    }

    /** "Diskon volume 10%" atau string kosong kalau tidak dapat diskon. */
    public function labelDiskon(): string
    {
        $persen = (float) $this->discount_percent;

        return $persen > 0
            ? 'Diskon volume ' . angka($persen, 0) . '%'
            : '';
    }
}
