<?php

namespace App\Http\Requests\Retur;

use App\Models\OrderReturn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi pengajuan return dari pelanggan.
 *
 * TIGA KEPUTUSAN VALIDASI YANG PERLU DIJELASKAN
 *
 * 1. reason wajib dan harus salah satu dari empat pilihan di Model.
 *    Rule::in dibangun dari array_keys(REASON_LABEL), bukan ditulis ulang
 *    sebagai daftar teks. Jadi kalau nanti ada alasan kelima, menambahnya di
 *    Model sudah cukup — aturan di sini ikut menerima dengan sendirinya.
 *
 * 2. description minimal 20 karakter. Kolomnya memang NOT NULL di migrasi,
 *    tapi "rusak" satu kata tidak cukup untuk admin memutuskan cetak ulang
 *    atau refund. Dua puluh karakter kira-kira satu kalimat pendek — cukup
 *    untuk memaksa penjelasan, tidak sampai menyiksa.
 *
 * 3. photo_path nullable, padahal foto bukti jelas berguna. Tidak diwajibkan
 *    karena sebagian alasan return tidak bisa difoto: pesanan 500 eksemplar
 *    yang datang 480 tidak terlihat kurang di foto mana pun. Untuk kasus itu,
 *    yang membuktikan adalah penjelasan dan pemeriksaan admin.
 */
class AjukanReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        /*
         | Kepemilikan pesanan diperiksa controller dengan abort_unless, dan
         | status pesanan diperiksa OrderWorkflowService::ajukanReturn().
         | Keduanya bukan tugas validasi formulir.
         */
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => [
                'required',
                Rule::in(array_keys(OrderReturn::REASON_LABEL)),
            ],

            'description' => ['required', 'string', 'min:20', 'max:2000'],

            /*
             * image DAN mimes dua-duanya ditulis, dan itu bukan pengulangan.
             *
             * image memeriksa bahwa berkasnya benar-benar gambar yang bisa
             * dibaca. mimes membatasi JENIS gambar yang diterima — tanpa itu,
             * berkas .svg lolos sebagai "gambar", padahal SVG bisa berisi
             * JavaScript yang berjalan saat dibuka di browser.
             *
             * max:2048 satuannya kilobyte, jadi 2 MB. Sama dengan batas bukti
             * transfer di PaymentController, supaya pelanggan tidak menghadapi
             * dua batas berbeda di satu aplikasi.
             */
            'photo_path' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'reason'      => 'alasan',
            'description' => 'penjelasan',
            'photo_path'  => 'foto bukti',
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required'   => 'Pilih dulu alasan pengajuannya.',
            'description.min'   => 'Penjelasan minimal 20 karakter supaya kami bisa menilainya.',
        ];
    }
}
