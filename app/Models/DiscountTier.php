<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Satu anak tangga diskon volume.
 *
 *   min_quantity  percent
 *             50     5.00
 *            100    10.00
 *            250    15.00
 *            500    20.00
 *
 * Berlaku umum untuk semua kategori. Dihitung per item, memakai jumlah item
 * itu sendiri — 500 kartu nama tetap dapat 20% walau cuma satu dari tiga
 * item dalam pesanan.
 *
 * @property int    $id
 * @property int    $min_quantity
 * @property string $percent
 * @property bool   $is_active
 */
class DiscountTier extends Model
{
    protected $fillable = [
        'min_quantity',
        'percent',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_quantity' => 'integer',
            'percent'      => 'decimal:2',
            'is_active'    => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Semua tangga aktif, tertinggi dulu.
     *
     * Dipanggil SEKALI oleh PricingService, lalu hasilnya dioper ke
     * persenUntuk() untuk tiap item. Lihat penjelasan N+1 di method berikutnya.
     */
    public static function semuaAktif(): Collection
    {
        return static::query()
            ->aktif()
            ->orderByDesc('min_quantity')
            ->get();
    }

    /**
     * Persentase diskon untuk suatu jumlah. Kembaliannya 0.0 kalau tidak ada
     * tangga yang lolos.
     *
     * Aturannya: ambil SATU tangga tertinggi yang ambangnya masih di bawah
     * atau sama dengan jumlah. Pesan 120 -> tangga 100 -> 10%. Pesan 40 ->
     * tidak ada yang lolos -> 0%. Tangga tidak ditumpuk.
     *
     * CARA MEMANGGILNYA PENTING
     *
     * Tanpa argumen, method ini menembak satu query ke database:
     *
     *     foreach ($items as $item) {
     *         DiscountTier::persenUntuk($item->quantity);   // 1 query per item
     *     }
     *
     * Keranjang berisi 5 item jadi 5 query, padahal isi tabelnya sama persis
     * setiap kali. Inilah masalah N+1 dalam bentuk paling sederhana.
     *
     * Cara yang benar, dan inilah yang dipakai PricingService:
     *
     *     $tangga = DiscountTier::semuaAktif();             // 1 query, sekali
     *     foreach ($items as $item) {
     *         DiscountTier::persenUntuk($item->quantity, $tangga);  // 0 query
     *     }
     *
     * Perhatikan perbedaan method yang dipakai saat $tangga dioper:
     * first() milik Collection (menyaring di memori PHP), bukan first()
     * milik Builder (menembak SQL). Namanya kebetulan sama, kerjanya beda.
     */
    public static function persenUntuk(int $jumlah, ?Collection $tangga = null): float
    {
        $tangga ??= static::semuaAktif();

        $cocok = $tangga
            ->sortByDesc('min_quantity')
            ->first(fn (self $t) => $jumlah >= $t->min_quantity);

        return $cocok ? (float) $cocok->percent : 0.0;
    }

    /**
     * Besar potongan dalam rupiah, bukan persen.
     * Dibulatkan ke rupiah penuh — PraroroBall tidak mengenal sen.
     */
    public static function potonganUntuk(float $nilai, int $jumlah, ?Collection $tangga = null): float
    {
        return round($nilai * static::persenUntuk($jumlah, $tangga) / 100, 0);
    }
}
