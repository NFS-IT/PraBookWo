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
 * Pintu masuk staf: admin dan operator produksi.
 *
 * Tidak ada form pendaftaran yang mengarah ke sini. Akun staf pertama
 * dibuat lewat StafSeeder, sisanya dibuat oleh admin dari dalam
 * (Admin\PenggunaController).
 */
class StafLoginController extends Controller
{
    public function create(): View
    {
        return view('auth.staf-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $kredensial = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        /*
         * Nilai array pada kunci 'role' diterjemahkan Laravel menjadi
         * whereIn, jadi hanya admin dan operator yang bisa cocok di sini.
         * Pelanggan yang salah pintu akan ditolak seperti kredensial salah.
         */
        $cocok = Auth::attempt(
            [...$kredensial, 'role' => [User::ROLE_ADMIN, User::ROLE_OPERATOR]],
            $request->boolean('remember'),
        );

        if (! $cocok) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah, atau akun ini bukan akun staf.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }
}
