<?php

namespace App\Http\Requests\Retur;

use App\Models\OrderReturn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi keputusan admin atas satu pengajuan return.
 *
 * Formulirnya punya tiga kolom yang saling bergantung, dan di situlah seluruh
 * kerumitan berkas ini:
 *
 *     keputusan      setujui | tolak
 *     resolution     cetak_ulang | refund   <- hanya kalau setujui
 *     refund_amount  nominal                <- hanya kalau refund
 *
 * ATURAN BERSYARAT, BUKAN NULLABLE SEMUA
 *
 * Cara paling mudah adalah membuat ketiganya nullable dan memeriksa
 * kombinasinya di controller. Masalahnya, admin yang memilih "setujui" lalu
 * lupa memilih bentuk penyelesaiannya akan tersimpan sebagai return disetujui
 * tanpa keputusan apa pun — pesanan menggantung, dan tidak ada yang tahu
 * apakah harus dicetak ulang atau dikembalikan uangnya.
 *
 * required_if menolaknya di depan pintu.
 */
class PutusanReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var OrderReturn $retur */
        $retur = $this->route('orderReturn');

        return [
            'keputusan' => ['required', Rule::in(['setujui', 'tolak'])],

            'resolution' => [
                'required_if:keputusan,setujui',
                'nullable',
                Rule::in(array_keys(OrderReturn::RESOLUTION_LABEL)),
            ],

            /*
             * Batas atasnya total pesanan, bukan tak terhingga.
             *
             * max dibaca dari pesanan yang sedang ditinjau lewat relasi. Tanpa
             * batas ini, salah ketik satu nol membuat catatan refund sepuluh
             * kali lebih besar dari nilai pesanannya — dan karena refund
             * dicatat sebagai keputusan, angka itulah yang nanti dibaca bagian
             * keuangan.
             */
            'refund_amount' => [
                'required_if:resolution,' . OrderReturn::RESOLUTION_REFUND,
                'nullable',
                'numeric',
                'min:1',
                'max:' . (float) $retur->order->total,
            ],

            /*
             * Alasan WAJIB kalau pengajuan ditolak.
             *
             * Pelanggan membaca kolom ini di halaman pesanannya. Penolakan
             * tanpa alasan cuma memindahkan pertanyaannya ke telepon.
             */
            'admin_note' => [
                'required_if:keputusan,tolak',
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'keputusan'     => 'keputusan',
            'resolution'    => 'bentuk penyelesaian',
            'refund_amount' => 'nominal pengembalian',
            'admin_note'    => 'catatan admin',
        ];
    }

    public function messages(): array
    {
        return [
            'resolution.required_if' =>
                'Pilih bentuk penyelesaiannya: cetak ulang atau pengembalian dana.',
            'refund_amount.required_if' =>
                'Nominal pengembalian wajib diisi kalau keputusannya refund.',
            'refund_amount.max' =>
                'Nominal pengembalian tidak boleh lebih besar dari total pesanan.',
            'admin_note.required_if' =>
                'Alasan penolakan wajib diisi — pelanggan akan membacanya.',
        ];
    }
}
