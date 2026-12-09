<?php

namespace App\Http\Requests\Pengiriman;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi penyerahan paket ke kurir.
 *
 * Di sinilah nomor resi jadi wajib — kecuali untuk "Ambil Sendiri", yang
 * memang tidak punya resi karena pelanggan datang ke tempat.
 *
 * Perhatikan: syaratnya dibaca dari MODEL ($shipment->butuhResi()), bukan
 * ditulis ulang sebagai required_unless:courier,Ambil Sendiri. Dengan begitu,
 * kalau suatu saat ada kurir lain tanpa resi — misalnya "Diantar Sendiri" —
 * yang disunting cuma satu method di Model Shipment, dan aturan validasi di
 * sini ikut benar tanpa disentuh.
 */
class KirimPengirimanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Shipment $shipment */
        $shipment = $this->route('shipment');

        return [
            'tracking_number' => [
                $shipment->butuhResi() ? 'required' : 'nullable',
                'string',
                'max:60',
            ],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tracking_number' => 'nomor resi',
            'note'            => 'catatan pengiriman',
        ];
    }

    public function messages(): array
    {
        return [
            'tracking_number.required' =>
                'Nomor resi wajib diisi untuk pengiriman lewat kurir. '
                . 'Pilih kurir "Ambil Sendiri" kalau barang diambil pelanggan di tempat.',
        ];
    }
}
