<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Masuk dan keluar.
 */
class LoginController extends Controller
{
    public function tampilkan(): View
    {
        return view('auth.masuk');
    }

    public function masuk(LoginRequest $request): RedirectResponse
    {
        /*
         * Auth::attempt() mengerjakan empat hal sekaligus:
         *   1. mencari pengguna berdasarkan email
         *   2. mencocokkan kata sandi dengan hash yang tersimpan
         *   3. kalau cocok, menandai sesi sebagai sudah masuk
         *   4. mengembalikan true atau false
         *
         * Argumen keduanya menyalakan "ingat saya" — Laravel menyimpan token
         * di kolom remember_token dan di cookie yang bertahan lama, sehingga
         * pengguna tetap masuk walau menutup peramban.
         *
         * boolean('ingat') mengubah "on", "1", "true", atau tidak ada sama
         * sekali menjadi true/false yang benar. Checkbox HTML tidak mengirim
         * apa pun saat tidak dicentang — itu jebakan klasik.
         */
        $berhasil = Auth::attempt(
            $request->only('email', 'password'),
            $request->boolean('ingat')
        );

        if (! $berhasil) {
            /*
             * SATU PESAN UNTUK DUA KEMUNGKINAN KESALAHAN
             *
             * "Email atau kata sandi tidak cocok" — bukan "email tidak
             * terdaftar" dan bukan "kata sandi salah".
             *
             * Kalau dibedakan, siapa pun bisa memakai formulir masuk untuk
             * menguji apakah sebuah email terdaftar di sistem ini. Itu
             * kebocoran yang kelihatannya sepele, tapi berguna untuk
             * penyerang yang sedang menyusun daftar sasaran.
             *
             * Pesannya dilampirkan ke kolom 'email' supaya muncul di atas
             * formulir, bukan menempel di kolom kata sandi.
             */
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak cocok.',
            ]);
        }

        // Alasannya sama dengan di RegisterController: menutup session fixation.
        $request->session()->regenerate();

        /*
         * intended() mengembalikan pengguna ke halaman yang TADI dia coba
         * buka sebelum diminta masuk. Misalnya dia mengklik tautan ke
         * /keranjang, dilempar ke /masuk, lalu setelah berhasil langsung
         * sampai di /keranjang — bukan di beranda.
         *
         * Alamat itu disimpan middleware 'auth' saat melempar tadi. Kalau
         * tidak ada, dipakai alamat cadangan di dalam kurung.
         */
        return redirect()
            ->intended(route('beranda'))
            ->with('berhasil', 'Selamat datang kembali, ' . Auth::user()->name . '.');
    }

    /**
     * Keluar.
     *
     * Memakai Request biasa, bukan FormRequest — tidak ada yang perlu
     * divalidasi di sini.
     */
    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();

        /*
         * Tiga langkah, dan ketiganya perlu:
         *
         *   logout()          melupakan pengguna
         *   invalidate()      membuang seluruh isi sesi, termasuk keranjang
         *                     sementara dan pesan kilat yang belum terbaca
         *   regenerateToken() membuat token CSRF baru
         *
         * Tanpa invalidate(), sisa data sesi pengguna sebelumnya masih bisa
         * terbaca oleh orang berikutnya yang memakai komputer yang sama.
         */
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('beranda')
            ->with('info', 'Anda sudah keluar. Sampai jumpa lagi.');
    }
}
