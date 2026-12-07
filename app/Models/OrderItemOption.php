<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu opsi yang dipilih untuk satu item pesanan, beku sebagai salinan.
 *  
 * Kelas ini sengaja dibuat sebagai model biasa, bukan pivot belongsToMany
 * antara OrderItem dan OptionValue. Pivot Laravel akan membaca nama dan
 * nilai dari option_values yang hidup — persis yang ingin dihindari.
 *
 * @property int    $id
 * @property int    $order_item_id
 * @property int|null $option_value_id
 * @property string $group_name
 * @property string $value_name
 * @property string $modifier_type
 * @property string $modifier_value
 */
class OrderItemOption extends Model
{
    protected $fillable = [
        'order_item_id',
        'option_value_id',
        'group_name',
        'value_name',
        'modifier_type',
        'modifier_value',
    ];

    protected function casts(): array
    {
        return [
            'modifier_value' => 'decimal:4',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /** Jejak ke katalog. Boleh null; jangan dipakai membaca nama atau harga. */
    public function optionValue(): BelongsTo
    {
        return $this->belongsTo(OptionValue::class);
    }

    /**
     * "+Rp 15 / halaman", "+Rp 45.000", "x1,40".
     *
     * Kembarannya ada di OptionValue::labelEfek(). Sengaja tidak dipakai ulang
     * lewat pewarisan atau trait: yang satu membaca katalog hidup, yang satu
     * membaca salinan beku. Kalau suatu saat tampilan nota perlu beda dari
     * tampilan katalog, keduanya bisa berubah sendiri-sendiri.
     */
    public function labelEfek(?string $pricingMode = null): string
    {
        $nilai = (float) $this->modifier_value;

        if ($this->modifier_type === OptionValue::TYPE_MULTIPLY) {
            return $nilai == 1.0 ? 'Tanpa tambahan' : 'x' . angka($nilai, 2);
        }

        if ($nilai == 0.0) {
            return 'Tanpa tambahan';
        }

        $satuan = '';

        if ($this->modifier_type === OptionValue::TYPE_ADD_UNIT) {
            $satuan = match ($pricingMode) {
                ServiceCategory::MODE_HALAMAN => ' / halaman',
                ServiceCategory::MODE_LUAS    => ' / m2',
                default                       => '',
            };
        }

        return '+' . rupiah($nilai) . $satuan;
    }
}
