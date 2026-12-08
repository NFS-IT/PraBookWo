<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Pembuatan akun staf oleh admin.
 *
 * Route-nya dijaga middleware 'role:admin', jadi operator maupun pelanggan
 * yang menebak alamatnya tetap mendapat 403.
 */
class PenggunaController extends Controller
{
    /** Daftar staf + form tambah. */
    public function create(): View
    {
        return view('admin.pengguna.create', [
            'staf' => User::query()
                ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_OPERATOR])
                ->orderBy('name')
                ->get(),
        ]);
    }

    /** Menyimpan akun staf baru. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            // Hanya dua peran ini. 'customer' ditolak: pelanggan mendaftar sendiri.
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_OPERATOR])],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create($data);

        return redirect()
            ->route('admin.pengguna.create')
            ->with('sukses', 'Akun '.$user->labelPeran().' untuk '.$user->name.' berhasil dibuat.');
    }
}
