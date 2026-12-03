<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Pendaftaran akun pelanggan.
 *
 * Form publik ini hanya membuat akun berperan customer. Akun admin dan
 * operator sengaja tidak bisa dibuat dari sini — lihat StafSeeder.
 */
class RegisterController extends Controller
{
    /** Menampilkan form daftar. */
    public function create(): View
    {
        return view('auth.register');
    }

    /** Memproses form daftar. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        /*
         * Peran dipaksa customer di sini, bukan diambil dari $request.
         * Kalau role ikut dari form, siapa pun bisa mengirim role=admin
         * lewat tools seperti Postman dan langsung jadi administrator.
         *
         * Password tidak di-Hash::make() karena User::casts() sudah
         * menetapkan 'password' => 'hashed'.
         */
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => User::ROLE_CUSTOMER,
        ]);

        Auth::login($user);

        // Mencegah session fixation: ganti ID sesi setelah status login berubah.
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('sukses', 'Selamat datang, '.$user->name.'!');
    }
}
