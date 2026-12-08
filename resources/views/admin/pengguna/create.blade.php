@extends('layouts.app')

@section('judul', 'Tambah Akun Staf — PraBookWo')

@section('konten')
<div class="mx-auto max-w-3xl space-y-6 px-4 py-16">
    <div class="rounded-xl bg-white p-8 shadow-sm">
        <h1 class="text-2xl font-semibold">Tambah akun staf</h1>
        <p class="mt-1 text-sm text-neutral-500">
            Hanya admin yang bisa membuka halaman ini. Pelanggan mendaftar sendiri lewat halaman publik.
        </p>

        <form method="POST" action="{{ route('admin.pengguna.store') }}" class="mt-6 space-y-4" novalidate>
            @csrf

            <div>
                <label for="name" class="block text-sm font-medium">Nama lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autofocus
                       class="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 focus:border-neutral-900 focus:outline-none">
                @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-medium">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}"
                       class="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 focus:border-neutral-900 focus:outline-none">
                @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="role" class="block text-sm font-medium">Peran</label>
                <select id="role" name="role"
                        class="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 focus:border-neutral-900 focus:outline-none">
                    <option value="{{ \App\Models\User::ROLE_OPERATOR }}" @selected(old('role') === \App\Models\User::ROLE_OPERATOR)>
                        Operator Produksi
                    </option>
                    <option value="{{ \App\Models\User::ROLE_ADMIN }}" @selected(old('role') === \App\Models\User::ROLE_ADMIN)>
                        Administrator
                    </option>
                </select>
                @error('role') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="block text-sm font-medium">
                    Nomor HP <span class="font-normal text-neutral-400">(opsional)</span>
                </label>
                <input id="phone" name="phone" type="text" value="{{ old('phone') }}"
                       class="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 focus:border-neutral-900 focus:outline-none">
                @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium">Kata sandi</label>
                <input id="password" name="password" type="password"
                       class="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 focus:border-neutral-900 focus:outline-none">
                @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium">Ulangi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password"
                       class="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 focus:border-neutral-900 focus:outline-none">
            </div>

            <button type="submit"
                    class="w-full rounded-lg bg-neutral-900 px-4 py-2.5 font-medium text-white hover:bg-neutral-700">
                Buat akun
            </button>
        </form>
    </div>

    <div class="rounded-xl bg-white p-8 shadow-sm">
        <h2 class="text-lg font-semibold">Akun staf saat ini</h2>
        <ul class="mt-4 divide-y divide-neutral-200 text-sm">
            @forelse ($staf as $orang)
                <li class="flex items-center justify-between py-3">
                    <span>
                        <span class="font-medium">{{ $orang->name }}</span>
                        <span class="text-neutral-500">· {{ $orang->email }}</span>
                    </span>
                    <span class="rounded-full bg-neutral-100 px-3 py-1 text-xs">{{ $orang->labelPeran() }}</span>
                </li>
            @empty
                <li class="py-3 text-neutral-500">Belum ada akun staf.</li>
            @endforelse
        </ul>
    </div>

    <a href="{{ route('admin.dashboard') }}" class="inline-block text-sm text-neutral-600 underline">
        Kembali ke dasbor
    </a>
</div>
@endsection
