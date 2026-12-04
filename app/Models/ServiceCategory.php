<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jenis layanan cetak: "Cetak Buku", "Banner Flexi", "Kartu Nama", dan
 * apa pun yang admin tambahkan sendiri lewat panel.
 *
 * Model ini memegang satu pengetahuan penting yang tidak dimiliki model lain:
 * BAGAIMANA harga dasarnya dikalikan. Semua logika itu terkumpul di
 * pengaliMode() di bagian bawah file.
 *
 * @property int    $id
 * @property string $name
 * @property string $slug
 * @property string $pricing_mode
 * @property string $base_price
 * @property string $unit_label
 * @property int    $min_quantity
 * @property bool   $is_active
 */
class ServiceCategory extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Konstanta mode harga
    |--------------------------------------------------------------------------
    |
    | Kolomnya varchar, bukan enum PostgreSQL. Konstanta inilah yang jadi
    | satu-satunya daftar resmi nilai yang sah.
    |
    | Kenapa konstanta, bukan string mentah di mana-mana: kalau suatu saat
    | 'per_luas' mau diganti jadi 'per_meter', Anda cukup ubah satu baris di
    | sini. Kalau pakai string mentah, Anda harus mencarinya di 17 file dan
    | pasti ada satu yang kelewat.
    |
    */
    public const MODE_SATUAN  = 'per_satuan';
    public const MODE_HALAMAN = 'per_halaman';
    public const MODE_LUAS    = 'per_luas';

    /** Label yang dibaca manusia, dipakai di dropdown form admin. */
    public const MODE_LABEL = [
        self::MODE_SATUAN  => 'Per satuan jadi',
        self::MODE_HALAMAN => 'Per halaman',
        self::MODE_LUAS    => 'Per meter persegi',
    ];

    /** Penjelasan arti base_price untuk tiap mode, ditampilkan di form admin. */
    public const MODE_KETERANGAN = [
        self::MODE_SATUAN  => 'Harga untuk satu satuan jadi. Contoh: Rp 45.000 per box kartu nama.',
        self::MODE_HALAMAN => 'Harga untuk satu halaman. Contoh: Rp 250 per halaman.',
        self::MODE_LUAS    => 'Harga untuk satu meter persegi. Contoh: Rp 25.000 per m2.',
    ];

    /*
    |--------------------------------------------------------------------------
    | Kolom yang boleh diisi massal
    |--------------------------------------------------------------------------
    |
    | $fillable adalah daftar putih untuk create() dan update() yang menerima
    | array. Kolom di luar daftar ini diabaikan diam-diam.
    |
    | Gunanya: kalau form admin nanti kena manipulasi dan mengirim "id" atau
    | "created_at", keduanya tidak akan ikut tersimpan.
    |
    */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'pricing_mode',
        'base_price',
        'unit_label',
        'min_quantity',
        'accent_color',
        'is_active',
        'sort_order',
    ];

    /**
     * Pengubahan tipe otomatis saat data dibaca dari database.
     *
     * PERHATIKAN 'decimal:2'. Hasilnya adalah STRING "250.00", bukan float.
     * Ini disengaja oleh Laravel supaya angka uang tidak rusak oleh
     * ketidaktelitian float. Konsekuensinya:
     *
     *   $kategori->base_price + 100     -> jalan, PHP mengubah sendiri
     *   is_float($kategori->base_price) -> false
     *
     * Helper rupiah() dan angka() yang kita tulis di Tahap 1 sudah menerima
     * string, jadi di Blade tidak perlu konversi apa pun. Tapi di dalam
     * PricingService nanti kita tulis (float) secara eksplisit, supaya jelas
     * dibaca bahwa di situ sedang berhitung.
     */
    protected function casts(): array
    {
        return [
            'base_price'   => 'decimal:2',
            'min_quantity' => 'integer',
            'sort_order'   => 'integer',
            'is_active'    => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */

    /**
     * Grup opsi milik kategori ini: Ukuran, Kertas Isi, Cover.
     *
     * Sudah diurutkan di sini supaya setiap pemanggil mendapat urutan yang
     * sama tanpa perlu ingat menambahkan orderBy().
     */
    public function optionGroups(): HasMany
    {
        return $this->hasMany(OptionGroup::class)
                    ->orderBy('sort_order')
                    ->orderBy('name');
    }

    /*
    |--------------------------------------------------------------------------
    | Scope — potongan query yang bisa dirangkai
    |--------------------------------------------------------------------------
    |
    | Ditulis "scopeAktif", dipanggil "->aktif()". Laravel memotong awalan
    | "scope" dan mengecilkan huruf pertamanya.
    |
    | Gunanya menghindari pengulangan where('is_active', true) di belasan
    | controller — dan kalau definisi "aktif" berubah, cukup satu tempat.
    |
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
    | Logika mode harga
    |--------------------------------------------------------------------------
    */

    /** Apakah form pemesanan harus menanyakan jumlah halaman? */
    public function butuhHalaman(): bool
    {
        return $this->pricing_mode === self::MODE_HALAMAN;
    }

    /** Apakah form pemesanan harus menanyakan lebar dan tinggi? */
    public function butuhDimensi(): bool
    {
        return $this->pricing_mode === self::MODE_LUAS;
    }

    /**
     * Angka pengali untuk harga dasar, sesuai mode kategori ini.
     *
     *   per_halaman -> jumlah halaman      (buku 150 halaman -> 150)
     *   per_luas    -> luas dalam m2       (100 x 200 cm     -> 2.0)
     *   per_satuan  -> 1                   (kartu nama       -> 1)
     *
     * Inilah satu-satunya tempat di seluruh project yang tahu arti ketiga
     * mode itu. PricingService memanggil method ini dan tidak pernah
     * memeriksa pricing_mode sendiri.
     *
     * Penjaga max() di bawah adalah lapis terakhir, bukan lapis pertama.
     * Lapis pertamanya ada di FormRequest ('pages' => 'required|integer|min:1').
     * Tapi kalau toh ada halaman bernilai 0 yang lolos, lebih baik bukunya
     * dihargai seperti 1 halaman daripada gratis.
     */
    public function pengaliMode(?int $halaman = null, int|float|null $lebarCm = null, int|float|null $tinggiCm = null): float
    {
        return match ($this->pricing_mode) {
            self::MODE_HALAMAN => (float) max(1, (int) $halaman),
            self::MODE_LUAS    => max(0.0001, luas_m2($lebarCm, $tinggiCm)),
            default            => 1.0,
        };
    }

    /** "Per halaman", untuk ditampilkan di kartu katalog. */
    public function labelMode(): string
    {
        return self::MODE_LABEL[$this->pricing_mode] ?? $this->pricing_mode;
    }

    /** "Rp 250 / halaman", ringkasan harga dasar untuk kartu katalog. */
    public function labelHargaDasar(): string
    {
        $satuan = match ($this->pricing_mode) {
            self::MODE_HALAMAN => 'halaman',
            self::MODE_LUAS    => 'm2',
            default            => $this->unit_label,
        };

        return rupiah($this->base_price) . ' / ' . $satuan;
    }

    /**
     * Nama ikon <x-ikon> untuk kategori ini.
     *
     * Tidak ada kolom "icon" di tabel — kalau ada, admin harus mengisinya
     * setiap kali menambah kategori, dan pasti ada yang dibiarkan kosong.
     *
     * Jadi dipetakan di sini: lima kategori bawaan dapat ikonnya sendiri,
     * dan kategori apa pun yang admin tambahkan nanti jatuh ke ikon yang
     * masuk akal menurut mode harganya. Kategori "Undangan" bermode
     * per_satuan otomatis dapat ikon kartu — tidak cantik sekali, tapi
     * tidak pernah kosong.
     */
    public function namaIkon(): string
    {
        return match ($this->slug) {
            'cetak-buku'     => 'buku',
            'banner-spanduk' => 'banner',
            'poster'         => 'poster',
            'kartu-nama'     => 'kartu',
            'stiker-label'   => 'stiker',
            default          => match ($this->pricing_mode) {
                self::MODE_HALAMAN => 'buku',
                self::MODE_LUAS    => 'banner',
                default            => 'kartu',
            },
        };
    }

    /** Dipakai route model binding: /layanan/cetak-buku, bukan /layanan/1 */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
