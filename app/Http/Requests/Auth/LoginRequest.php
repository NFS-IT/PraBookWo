<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi formulir masuk.
 *
 * Perhatikan betapa longgarnya aturan di sini dibanding RegisterRequest.
 * Itu disengaja: tugas berkas ini cuma memastikan ada sesuatu untuk dicoba,
 * BUKAN memeriksa benar atau tidaknya. Pemeriksaan kredensial dilakukan
 * Auth::attempt() di controller.
 *
 * Kalau di sini ditulis 'password' => 'min:8', pengguna yang kata sandinya
 * dibuat sebelum aturan itu ada akan ditolak dengan pesan "kata sandi
 * minimal 8 karakter" — padahal kata sandinya benar, cuma pendek. Pesan
 * yang membingungkan, dan sekaligus membocorkan aturan kata sandi kepada
 * orang yang sedang menebak-nebak.
 */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'ingat'    => ['nullable', 'boolean'],
        ];
    }
}
