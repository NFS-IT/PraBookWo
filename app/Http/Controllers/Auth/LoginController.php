<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pintu masuk pelanggan.
 *
 * Staf sengaja tidak bisa masuk dari sini — lihat StafLoginController.
 */
class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $kredensial = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        /*
         * Kunci 'role' ikut dikirim ke Auth::attempt. Laravel menambahkannya
         * sebagai kondisi where pada query pencarian pengguna, jadi akun
         * admin dan operator tidak akan pernah cocok di halaman ini —
         * meskipun email dan kata sandinya benar.
         */
        $cocok = Auth::attempt(
            [...$kredensial, 'role' => User::ROLE_CUSTOMER],
            $request->boolean('remember'),
        );

        if (! $cocok) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Keluar, untuk semua peran.
     *
     * Perannya dibaca sebelum Auth::logout(), karena setelah itu
     * $request->user() sudah null. Staf dikembalikan ke pintu staf,
     * pelanggan ke pintu pelanggan.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $staf = $request->user()?->punyaPeran(User::ROLE_ADMIN, User::ROLE_OPERATOR) ?? false;

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route($staf ? 'admin.login' : 'login')
            ->with('sukses', 'Anda telah keluar.');
    }
}
