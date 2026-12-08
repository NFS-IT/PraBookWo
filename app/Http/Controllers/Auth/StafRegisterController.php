<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Pendaftaran akun staf.
 *
 * Jalur staf berdiri sendiri: daftar di /admin/register, masuk di
 * /admin/login, dan keluar kembali ke /admin/login. Tidak ada
 * persinggungan dengan jalur pelanggan.
 */
class StafRegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.staf-register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            // Hanya dua peran staf. 'customer' ditolak: pelanggan daftar di /register.
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_OPERATOR])],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')
            ->with('sukses', 'Akun '.$user->labelPeran().' berhasil dibuat.');
    }
}
