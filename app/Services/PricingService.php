<?php

namespace App\Services;

use App\Models\ServiceCategory;

class PricingService
{
    public function hitung(
        ServiceCategory $kategori,
        int $jumlah,
        ?int $halaman,
        int|float|null $lebarCm,
        int|float|null $tinggiCm,
        iterable $opsi
    ): array {
        // Faktor berdasarkan jenis layanan.
        $pengali = $kategori->pengaliMode(
            $halaman,
            $lebarCm,
            $tinggiCm
        );

        $hargaDasar = (float) $kategori->base_price;

        $tambahanPerUnit = 0;
        $tambahanTetap = 0;
        $pengaliOpsi = 1;

        // Hitung semua pilihan pelanggan.
        foreach ($opsi as $opsiItem) {
            $nilai = (float) $opsiItem->modifier_value;

            switch ($opsiItem->modifier_type) {
                case 'add_unit':
                    $tambahanPerUnit += $nilai;
                    break;

                case 'add_flat':
                    $tambahanTetap += $nilai;
                    break;

                case 'multiply':
                    $pengaliOpsi *= $nilai;
                    break;
            }
        }

        // Hitung harga satuan dan total.
        $hargaSatuan = (
            (($hargaDasar + $tambahanPerUnit) * $pengali)
            + $tambahanTetap
        ) * $pengaliOpsi;

        $hargaSatuan = round($hargaSatuan, 2);
        $total = round($hargaSatuan * $jumlah, 2);

        return [
            'unit_price' => $hargaSatuan,
            'line_total' => $total,
        ];
    }
}
