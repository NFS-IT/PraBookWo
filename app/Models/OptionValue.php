<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu pilihan yang bisa diklik pelanggan, berikut efeknya ke harga.
 *
 * Inilah model yang memegang uang. Tiga konstanta modifier_type di bawah
 * adalah inti dari seluruh sistem harga PraroroBall.
 *
 * @property int    $id
 * @property int    $option_group_id
 * @property string $name
 * @property string $modifier_type
 * @property string $modifier_value
 * @property bool   $is_default
 * @property bool   $is_active
 */
class OptionValue extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Tiga jenis pengubah harga
    |--------------------------------------------------------------------------
    |
    | Perbedaan ADD_UNIT dan ADD_FLAT adalah bagian tersulit dari sistem ini,
    | sekaligus yang paling sering salah. Perhatikan letaknya dalam rumus:
    |
    |   basis        = (harga_dasar + ADD_UNIT) x pengali_mode
    |   harga_satuan = (basis + ADD_FLAT) x MULTIPLY
    |
    | ADD_UNIT ada DI DALAM kurung yang dikalikan. ADD_FLAT ada di luarnya.
    |
    | Contoh buku 150 halaman:
    |   "HVS 80gr" add_unit 15      -> (250 + 15) x 150 = 39.750  (tambah 2.250)
    |   "Hard Cover" add_flat 45000 -> 39.750 + 45.000  = 84.750  (tambah 45.000)
    |
    | Kalau cover keliru ditandai add_unit, harganya jadi 45.250 x 150 =
    | Rp 6.787.500 per eksemplar. Kalau kertas keliru ditandai add_flat,
    | pelanggan dapat 150 halaman kertas mahal seharga Rp 15.
    |
    | Patokan sederhana untuk admin:
    |   Barangnya ikut banyak kalau halaman/ukuran bertambah?  -> add_unit
    |   Barangnya cuma satu, berapa pun halamannya?            -> add_flat
    |   Menaikkan harga secara persentase?                     -> multiply
    |
    */
    public const TYPE_ADD_UNIT = 'add_unit';
    public const TYPE_ADD_FLAT = 'add_flat';
    public const TYPE_MULTIPLY = 'multiply';

    public const TYPE_LABEL = [
        self::TYPE_ADD_UNIT => 'Tambah per satuan hitung',
        self::TYPE_ADD_FLAT => 'Tambah sekali per item',
        self::TYPE_MULTIPLY => 'Kalikan harga',
    ];

    public const TYPE_KETERANGAN = [
        self::TYPE_ADD_UNIT => 'Ikut dikali jumlah halaman atau luas. Untuk kertas, bahan, tinta.',
        self::TYPE_ADD_FLAT => 'Ditambahkan sekali saja per item. Untuk cover, finishing, mata ayam.',
        self::TYPE_MULTIPLY => 'Mengalikan seluruh harga. Untuk ukuran, jumlah sisi cetak.',
    ];

    protected $fillable = [
        'option_group_id',
        'name',
        'modifier_type',
        'modifier_value',
        'is_default',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'modifier_value' => 'decimal:4',
            'is_default'     => 'boolean',
            'is_active'      => 'boolean',
            'sort_order'     => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */

    public function optionGroup(): BelongsTo
    {
        return $this->belongsTo(OptionGroup::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    */

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeUrut(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /*
    |--------------------------------------------------------------------------
    | Bantuan tampilan
    |--------------------------------------------------------------------------
    */

    /**
     * Keterangan efek harga untuk ditampilkan di sebelah pilihan:
     * "+Rp 15 / halaman", "+Rp 45.000", "x1,4", atau "Tanpa tambahan".
     *
     * $pricingMode dioper dari luar, TIDAK diambil lewat
     * $this->optionGroup->serviceCategory->pricing_mode. Alasannya: rantai
     * itu memicu dua query tambahan untuk SETIAP nilai opsi. Satu kategori
     * dengan 8 nilai opsi akan jadi 16 query ekstra hanya untuk menulis
     * kata "halaman". Mengoper satu string jauh lebih murah.
     */
    public function labelEfek(?string $pricingMode = null): string
    {
        $nilai = (float) $this->modifier_value;

        if ($this->modifier_type === self::TYPE_MULTIPLY) {
            return $nilai == 1.0
                ? 'Tanpa tambahan'
                : 'x' . angka($nilai, 2);
        }

        if ($nilai == 0.0) {
            return 'Tanpa tambahan';
        }

        $satuan = '';

        if ($this->modifier_type === self::TYPE_ADD_UNIT) {
            $satuan = match ($pricingMode) {
                ServiceCategory::MODE_HALAMAN => ' / halaman',
                ServiceCategory::MODE_LUAS    => ' / m2',
                default                       => '',
            };
        }

        return '+' . rupiah($nilai) . $satuan;
    }
}
