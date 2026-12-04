<?php

namespace Database\Seeders;

use App\Models\OptionValue;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

/**
 * Katalog awal PraroroBall: lima jenis layanan cetak.
 *
 * Kelimanya sengaja dipilih supaya mencakup KETIGA pricing_mode dan KETIGA
 * modifier_type. Jadi begitu seeder ini jalan, seluruh cabang logika di
 * PricingService punya data nyata untuk diuji — bukan contoh karangan.
 *
 *   per_halaman -> Cetak Buku
 *   per_luas    -> Banner & Spanduk, Poster
 *   per_satuan  -> Kartu Nama, Stiker Label
 *
 * KESEPAKATAN PENULISAN DATA
 *
 * Nilai opsi ditulis sebagai array tiga unsur: [nama, modifier_type, nilai].
 * Urutan penulisannya menentukan sort_order, dan YANG PERTAMA DI TIAP GRUP
 * OTOMATIS JADI PILIHAN DEFAULT. Jadi tulislah pilihan termurah atau paling
 * umum di urutan pertama.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->katalog() as $data) {
            $grupData = $data['groups'];
            unset($data['groups']);

            $kategori = ServiceCategory::updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );

            foreach ($grupData as $i => $grupInfo) {
                $grup = $kategori->optionGroups()->updateOrCreate(
                    ['name' => $grupInfo['name']],
                    [
                        'help_text'   => $grupInfo['help_text'] ?? null,
                        'is_required' => true,
                        'sort_order'  => $i + 1,
                    ]
                );

                foreach ($grupInfo['values'] as $j => [$nama, $jenis, $nilai]) {
                    /*
                     * semuaOptionValues(), bukan optionValues().
                     *
                     * optionValues() punya saringan where('is_active', true).
                     * Kalau dipakai di sini, nilai yang pernah dinonaktifkan
                     * admin tidak akan ditemukan oleh updateOrCreate, lalu
                     * dibuat ulang sebagai baris kembar — dan unique(group, name)
                     * di migration akan menolaknya. Relasi tanpa saringan
                     * melihat semuanya.
                     */
                    $grup->semuaOptionValues()->updateOrCreate(
                        ['name' => $nama],
                        [
                            'modifier_type'  => $jenis,
                            'modifier_value' => $nilai,
                            'is_default'     => $j === 0,
                            'is_active'      => true,
                            'sort_order'     => $j + 1,
                        ]
                    );
                }
            }
        }
    }

    /**
     * Data katalognya. Dipisah jadi method sendiri supaya run() di atas tetap
     * terbaca sebagai algoritma, bukan tenggelam di antara empat puluh baris data.
     */
    private function katalog(): array
    {
        $unit  = OptionValue::TYPE_ADD_UNIT;   // ikut dikali halaman / luas
        $tetap = OptionValue::TYPE_ADD_FLAT;   // sekali per item
        $kali  = OptionValue::TYPE_MULTIPLY;   // mengalikan hasil

        return [

            /*
            |------------------------------------------------------------------
            | 1. CETAK BUKU — per halaman
            |------------------------------------------------------------------
            |
            | Harga dasar Rp 250 artinya per HALAMAN, bukan per buku.
            | Kertas memakai add_unit karena tiap halaman butuh kertas.
            | Cover dan jilid memakai add_flat karena cuma satu per buku.
            */
            [
                'name'         => 'Cetak Buku',
                'slug'         => 'cetak-buku',
                'description'  => 'Cetak buku, modul kuliah, novel, dan laporan. Minimal 10 eksemplar, hasil jilid rapi siap edar.',
                'pricing_mode' => ServiceCategory::MODE_HALAMAN,
                'base_price'   => 250,
                'unit_label'   => 'eksemplar',
                'min_quantity' => 10,
                'accent_color' => '#FF5CA8',
                'sort_order'   => 1,
                'groups'       => [
                    [
                        'name'      => 'Ukuran',
                        'help_text' => 'Ukuran jadi setelah dipotong',
                        'values'    => [
                            ['A5 (14,8 x 21 cm)',   $kali, 1.0],
                            ['B5 (17,6 x 25 cm)',   $kali, 1.2],
                            ['A4 (21 x 29,7 cm)',   $kali, 1.4],
                        ],
                    ],
                    [
                        'name'      => 'Kertas Isi',
                        'help_text' => 'Tambahan dihitung per halaman',
                        'values'    => [
                            ['HVS 70gr',            $unit, 0],
                            ['HVS 80gr',            $unit, 15],
                            ['Book Paper 57gr',     $unit, 35],
                            ['Art Paper 120gr',     $unit, 85],
                        ],
                    ],
                    [
                        'name'      => 'Cover',
                        'help_text' => 'Satu cover per eksemplar',
                        'values'    => [
                            ['Soft Cover Art Carton 230gr', $tetap, 8000],
                            ['Soft Cover + Laminasi Doff',  $tetap, 12000],
                            ['Hard Cover',                  $tetap, 45000],
                        ],
                    ],
                    [
                        'name'      => 'Jilid',
                        'values'    => [
                            ['Lem Panas',      $tetap, 0],
                            ['Spiral Kawat',   $tetap, 9000],
                            ['Jahit Benang',   $tetap, 12000],
                        ],
                    ],
                ],
            ],

            /*
            |------------------------------------------------------------------
            | 2. BANNER & SPANDUK — per meter persegi
            |------------------------------------------------------------------
            |
            | Bahan memakai add_unit karena banner 6 m2 butuh enam kali lebih
            | banyak bahan daripada yang 1 m2. Finishing memakai add_flat
            | karena sepasang mata ayam tetap sepasang, seberapa pun besarnya.
            */
            [
                'name'         => 'Banner & Spanduk',
                'slug'         => 'banner-spanduk',
                'description'  => 'Cetak banner indoor dan spanduk outdoor dengan tinta tahan cuaca. Ukuran bebas, dihitung per meter persegi.',
                'pricing_mode' => ServiceCategory::MODE_LUAS,
                'base_price'   => 25000,
                'unit_label'   => 'lembar',
                'min_quantity' => 1,
                'accent_color' => '#00F0FF',
                'sort_order'   => 2,
                'groups'       => [
                    [
                        'name'      => 'Bahan',
                        'help_text' => 'Tambahan dihitung per meter persegi',
                        'values'    => [
                            ['Flexi China 280gr',  $unit, 0],
                            ['Flexi Korea 340gr',  $unit, 8000],
                            ['Albatros 400gr',     $unit, 15000],
                        ],
                    ],
                    [
                        'name'      => 'Finishing',
                        'values'    => [
                            ['Tanpa Finishing',    $tetap, 0],
                            ['Mata Ayam',          $tetap, 5000],
                            ['Selongsong Pipa',    $tetap, 12000],
                            ['Rangka Bambu',       $tetap, 25000],
                        ],
                    ],
                ],
            ],

            /*
            |------------------------------------------------------------------
            | 3. POSTER — per meter persegi
            |------------------------------------------------------------------
            |
            | Mode sama dengan banner tapi harga dasarnya jauh lebih tinggi,
            | karena kualitas cetaknya beda kelas. Ini contoh kenapa harga
            | dasar melekat di kategori, bukan di sistem.
            */
            [
                'name'         => 'Poster',
                'slug'         => 'poster',
                'description'  => 'Poster resolusi tinggi untuk pameran, seminar, dan dekorasi. Warna pekat, tajam sampai jarak baca dekat.',
                'pricing_mode' => ServiceCategory::MODE_LUAS,
                'base_price'   => 45000,
                'unit_label'   => 'lembar',
                'min_quantity' => 1,
                'accent_color' => '#BC6CFF',
                'sort_order'   => 3,
                'groups'       => [
                    [
                        'name'      => 'Bahan',
                        'help_text' => 'Tambahan dihitung per meter persegi',
                        'values'    => [
                            ['Art Paper 150gr',    $unit, 0],
                            ['Albatros 400gr',     $unit, 12000],
                            ['Vinyl Sticker',      $unit, 20000],
                        ],
                    ],
                    [
                        'name'      => 'Laminasi',
                        'values'    => [
                            ['Tanpa Laminasi',     $tetap, 0],
                            ['Laminasi Doff',      $tetap, 8000],
                            ['Laminasi Glossy',    $tetap, 8000],
                        ],
                    ],
                ],
            ],

            /*
            |------------------------------------------------------------------
            | 4. KARTU NAMA — per satuan
            |------------------------------------------------------------------
            |
            | Satuannya box isi 100, bukan lembar. Jadi "jumlah 5" berarti
            | 500 kartu. Ini sebabnya unit_label perlu ada: tanpa tulisan
            | "box (100 pcs)", pelanggan akan mengira memesan 5 lembar.
            |
            | "2 Sisi" memakai multiply karena mencetak bolak-balik menaikkan
            | seluruh biaya secara proporsional — tinta, waktu mesin, dan
            | risiko gagal — bukan menambah angka tetap.
            */
            [
                'name'         => 'Kartu Nama',
                'slug'         => 'kartu-nama',
                'description'  => 'Kartu nama premium dengan pilihan finishing. Satu box berisi 100 lembar, potong presisi.',
                'pricing_mode' => ServiceCategory::MODE_SATUAN,
                'base_price'   => 45000,
                'unit_label'   => 'box (100 pcs)',
                'min_quantity' => 1,
                'accent_color' => '#FFB86B',
                'sort_order'   => 4,
                'groups'       => [
                    [
                        'name'      => 'Bahan',
                        'values'    => [
                            ['Art Carton 260gr',   $unit, 0],
                            ['Art Carton 310gr',   $unit, 12000],
                            ['Fancy Paper',        $unit, 28000],
                        ],
                    ],
                    [
                        'name'      => 'Sisi Cetak',
                        'values'    => [
                            ['1 Sisi',             $kali, 1.0],
                            ['2 Sisi',             $kali, 1.6],
                        ],
                    ],
                    [
                        'name'      => 'Finishing',
                        'values'    => [
                            ['Laminasi Doff',      $tetap, 0],
                            ['Laminasi Glossy',    $tetap, 5000],
                            ['Spot UV',            $tetap, 25000],
                            ['Hot Print Emas',     $tetap, 40000],
                        ],
                    ],
                ],
            ],

            /*
            |------------------------------------------------------------------
            | 5. STIKER LABEL — per satuan
            |------------------------------------------------------------------
            */
            [
                'name'         => 'Stiker Label',
                'slug'         => 'stiker-label',
                'description'  => 'Stiker label produk dalam bentuk roll. Tahan air, cocok untuk kemasan makanan dan kosmetik.',
                'pricing_mode' => ServiceCategory::MODE_SATUAN,
                'base_price'   => 35000,
                'unit_label'   => 'roll (500 pcs)',
                'min_quantity' => 1,
                'accent_color' => '#00F0FF',
                'sort_order'   => 5,
                'groups'       => [
                    [
                        'name'      => 'Bahan',
                        'values'    => [
                            ['Chromo',             $unit, 0],
                            ['Vinyl',              $unit, 18000],
                            ['Transparan',         $unit, 22000],
                        ],
                    ],
                    [
                        'name'      => 'Potongan',
                        'help_text' => 'Die cut mengikuti bentuk desain',
                        'values'    => [
                            ['Kiss Cut',           $tetap, 0],
                            ['Die Cut',            $tetap, 15000],
                        ],
                    ],
                ],
            ],

        ];
    }
}
