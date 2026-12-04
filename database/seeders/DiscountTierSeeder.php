<?php

namespace Database\Seeders;

use App\Models\DiscountTier;
use Illuminate\Database\Seeder;

/**
 * Tangga diskon volume.
 *
 * Angka-angka ini bukan patokan mati — admin bisa mengubahnya lewat panel
 * di Tahap 17. Seeder cuma menyediakan titik awal yang masuk akal.
 */
class DiscountTierSeeder extends Seeder
{
    public function run(): void
    {
        $tangga = [
            // jumlah minimal => persen diskon
            50  => 5,
            100 => 10,
            250 => 15,
            500 => 20,
        ];

        foreach ($tangga as $minimal => $persen) {
            DiscountTier::updateOrCreate(
                ['min_quantity' => $minimal],
                ['percent' => $persen, 'is_active' => true]
            );
        }
    }
}
