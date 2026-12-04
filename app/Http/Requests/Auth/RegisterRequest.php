<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pendaftaran akun baru.
 *
 * KENAPA KELAS TERSENDIRI, BUKAN $request->validate() DI CONTROLLER
 *
 * Tiga alasan, dan ketiganya baru terasa setelah project membesar:
 *
 * 1. Controller tetap pendek dan terbaca sebagai alur: ambil data, simpan,
 *    arahkan. Aturan validasi yang panjang tidak menenggelamkannya.
 *
 * 2. Laravel menjalankan kelas ini SEBELUM method controller dipanggil.
 *    Jadi kalau ada yang tidak sah, controller tidak pernah dijalankan sama
 *    sekali — tidak ada kemungkinan setengah jalan.
 *
 * 3. Aturannya bisa dibaca dan diubah tanpa membuka controller. Saat dosen
 *    bertanya "validasinya apa saja", jawabannya satu berkas ini.
 */
class RegisterRequest extends FormRequest
{
    /**
     * Siapa yang boleh mengirim permintaan ini.
     *
     * Pendaftaran terbuka untuk umum, jadi selalu true. Nanti di panel admin
     * (Tahap 17) method ini akan berisi pengecekan peran yang sesungguhnya —
     * di situlah gunanya terlihat.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],

            /*
             * unique:users,email memeriksa ke database: tabel users, kolom
             * email. Tanpa ini, pendaftar kedua dengan email yang sama akan
             * lolos validasi lalu ditolak PostgreSQL sebagai error 500 —
             * benar hasilnya, tapi pengguna melihat halaman error, bukan
             * pesan yang bisa dia perbaiki.
             */
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],

            /*
             * confirmed mencari kolom bernama password_confirmation di
             * formulir dan memastikan isinya sama. Nama kolom keduanya
             * memang harus persis begitu — Laravel yang menentukan.
             */
            'password' => ['required', 'string', 'min:8', 'confirmed'],

            'phone'   => ['nullable', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }
}
