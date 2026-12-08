@extends('layouts.app')

@section('judul', 'Daftar Staf — PraBookWo')

@section('konten')
<div class="flex min-h-screen items-center justify-center px-4 py-10">
    <div class="w-full max-w-md rounded-xl bg-neutral-900 p-8 text-neutral-100 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-widest text-neutral-400">Area Staf</p>
        <h1 class="mt-1 text-2xl font-semibold">Buat akun staf</h1>
        <p class="mt-1 text-sm text-neutral-400">Untuk administrator dan operator produksi.</p>

        <form method="POST" action="{{ route('admin.register') }}" class="mt-6 space-y-4" novalidate>
            @csrf

            <div>
                <label for="name" class="block text-sm font-medium">Nama lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autofocus
                       class="mt-1 w-full rounded-lg border border-neutral-700 bg-neutral-800 px-3 py-2 text-neutral-100 focus:border-neutral-400 focus:outline-none">
                @error('name') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-medium">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}"
                       class="mt-1 w-full rounded-lg border border-neutral-700 bg-neutral-800 px-3 py-2 text-neutral-100 focus:border-neutral-400 focus:outline-none">
                @error('email') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="role" class="block text-sm font-medium">Peran</label>
                <select id="role" name="role"
                        class="mt-1 w-full rounded-lg border border-neutral-700 bg-neutral-800 px-3 py-2 text-neutral-100 focus:border-neutral-400 focus:outline-none">
                    <option value="{{ \App\Models\User::ROLE_OPERATOR }}" @selected(old('role') === \App\Models\User::ROLE_OPERATOR)>
                        Operator Produksi
                    </option>
                    <option value="{{ \App\Models\User::ROLE_ADMIN }}" @selected(old('role') === \App\Models\User::ROLE_ADMIN)>
                        Administrator
                    </option>
                </select>
                @error('role') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="block text-sm font-medium">
                    Nomor HP <span class="font-normal text-neutral-500">(opsional)</span>
                </label>
                <input id="phone" name="phone" type="text" value="{{ old('phone') }}"
                       class="mt-1 w-full rounded-lg border border-neutral-700 bg-neutral-800 px-3 py-2 text-neutral-100 focus:border-neutral-400 focus:outline-none">
                @error('phone') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium">Kata sandi</label>
                <input id="password" name="password" type="password"
                       class="mt-1 w-full rounded-lg border border-neutral-700 bg-neutral-800 px-3 py-2 text-neutral-100 focus:border-neutral-400 focus:outline-none">
                @error('password') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium">Ulangi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password"
                       class="mt-1 w-full rounded-lg border border-neutral-700 bg-neutral-800 px-3 py-2 text-neutral-100 focus:border-neutral-400 focus:outline-none">
            </div>

            <button type="submit"
                    class="w-full rounded-lg bg-white px-4 py-2.5 font-medium text-neutral-900 hover:bg-neutral-200">
                Daftar
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-neutral-400">
            Sudah punya akun staf?
            <a href="{{ route('admin.login') }}" class="font-medium text-white underline">Masuk</a>
        </p>
    </div>
</div>
@endsection
