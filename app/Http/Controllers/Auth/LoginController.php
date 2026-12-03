<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Masuk dan keluar untuk ketiga peran.
 *
 * Satu pintu login untuk admin, operator, dan customer — konsekuensi dari
 * keputusan satu tabel users (lihat komentar di App\Models\User). Yang
 * membedakan adalah ke mana pengguna diarahkan setelah berhasil masuk.
 */
class LoginController extends Controller
{
    /** Menampilkan form masuk. */
    public function create(): View
    {
        return view('auth.login');
    }

    /** Memproses form masuk. */
    public function store(Request $request): RedirectResponse
    {
        $kredensial = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($kredensial, $request->boolean('remember'))) {
            /*
             * Pesannya sengaja tidak menyebut mana yang salah. Kalau kita
             * bilang "email tidak terdaftar", penyerang dapat memakai form
             * ini untuk memeriksa email mana saja yang punya akun.
             */
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /** Keluar. */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        // Buang seluruh isi sesi, lalu terbitkan token CSRF baru.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('sukses', 'Anda telah keluar.');
    }
}
