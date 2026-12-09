<?php

namespace App\Http\Requests\Pengiriman;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pembuatan baris pengiriman baru.
 *
 * Nomor resi SENGAJA nullable di sini, padahal nanti wajib di
 * KirimPengirimanRequest. Urutannya mengikuti kenyataan di percetakan: paket
 * dikemas dan surat jalannya dicetak lebih dulu, resi baru ada setelah kurir
 * datang mengambil.
 *
 * Kalau resi diwajibkan sejak sekarang, admin terpaksa mengarang nomor supaya
 * formulirnya mau tersimpan.
 */
class SimpanPengirimanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'courier'         => ['required', 'string', 'max:50'],
            'tracking_number' => ['nullable', 'string', 'max:60'],
            'note'            => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'courier'         => 'kurir',
            'tracking_number' => 'nomor resi',
            'note'            => 'catatan pengiriman',
        ];
    }
}
