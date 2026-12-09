<?php

namespace App\Http\Requests\Produksi;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi catatan operator saat menyelesaikan atau memperbarui satu tahap.
 *
 * Isinya cuma satu kolom nullable, jadi terlihat seperti FormRequest yang
 * tidak perlu ada. Tetap dibuat karena dua alasan:
 *
 *   1. max:2000 mencegah kolom text diisi tempelan ribuan baris yang membuat
 *      papan kerja operator tidak terbaca.
 *   2. Kalau nanti catatan diwajibkan untuk tahap QC — usul yang masuk akal —
 *      yang disunting satu berkas ini, bukan dua method di controller.
 */
class CatatanTahapRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Izin ditangani middleware 'role:admin,operator' di routes/web.php.
        return true;
    }

    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['note' => 'catatan'];
    }
}
