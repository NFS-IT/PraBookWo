<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Tahap 1 dari tujuh tahap wajib: Registrasi.
 */
class RegisterController extends Controller
{
    public function tampilkan(): View
    {
        return view('auth.daftar');
    }

    /**
     * Perhatikan parameternya: RegisterRequest, bukan Request biasa.
     *
     * Dengan menuliskan kelas itu, Laravel menjalankan validasinya lebih dulu.
     * Kalau gagal, pengguna dikembalikan ke formulir berikut pesan kesalahan
     * dan isian lamanya, dan method ini TIDAK PERNAH dijalankan. Jadi di
     * dalam sini kita boleh menganggap semua data sudah sah.
     */
    public function simpan(RegisterRequest $request): RedirectResponse
    {
        /*
         * BAGIAN PALING PENTING DI BERKAS INI
         *
         * Perhatikan 'role' ditulis sendiri, bukan diambil dari formulir.
         *
         * Kolom role ada di $fillable Model User, artinya dia BISA diisi
         * lewat create() massal. Kalau di sini ditulis
         *
         *     User::create($request->all())
         *
         * maka siapa pun yang membuka DevTools dan menambahkan kolom
         * tersembunyi bernama "role" berisi "admin" akan mendaftar sebagai
         * administrator. Formulirnya sendiri tidak punya kolom itu, tapi
         * permintaan HTTP tidak harus datang dari formulir kita.
         *
         * $request->validated() hanya mengembalikan kolom yang ADA ATURANNYA
         * di RegisterRequest. Karena 'role' tidak punya aturan di sana, dia
         * tidak ikut — walaupun dikirim. Lalu kita tempelkan sendiri
         * nilainya. Dua lapis penjagaan untuk satu baris yang gampang
         * diabaikan.
         *
         * Akun admin dan operator tidak pernah dibuat lewat pendaftaran.
         * Keduanya lahir dari seeder, atau nanti dari panel admin.
         */
        $user = User::create([
            ...$request->validated(),
            'role' => User::ROLE_CUSTOMER,
        ]);

        /*
         * Langsung masukkan, supaya pengguna tidak perlu mengetik ulang
         * kredensial yang baru saja dia buat.
         *
         * Kata sandinya? Tidak di-hash di sini. Cast 'password' => 'hashed'
         * di Model User sudah mengerjakannya saat create() dipanggil.
         */
        Auth::login($user);

        /*
         * Ganti ID sesi setelah status login berubah.
         *
         * Tanpa ini, ID sesi yang dipegang pengunjung sebelum login tetap
         * berlaku sesudahnya. Penyerang yang sempat menanamkan ID sesi
         * pilihannya ke peramban korban akan ikut masuk sebagai korban —
         * namanya session fixation. Satu baris ini menutupnya.
         */
        $request->session()->regenerate();

        return redirect()
            ->route('beranda')
            ->with('berhasil', 'Selamat datang, ' . $user->name . '. Akun Anda sudah aktif.');
    }
}
