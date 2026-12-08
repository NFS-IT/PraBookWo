@extends('layouts.app')

@section('judul', 'Masuk Staf — PraBookWo')

@section('konten')
<div class="flex min-h-screen items-center justify-center px-4 py-10">
    <div class="w-full max-w-md rounded-xl bg-neutral-900 p-8 text-neutral-100 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-widest text-neutral-400">Area Staf</p>
        <h1 class="mt-1 text-2xl font-semibold">Masuk</h1>
        <p class="mt-1 text-sm text-neutral-400">Khusus admin dan operator produksi.</p>

        <form method="POST" action="{{ route('admin.login') }}" class="mt-6 space-y-4" novalidate>
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium">Email staf</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autofocus
                       class="mt-1 w-full rounded-lg border border-neutral-700 bg-neutral-800 px-3 py-2 text-neutral-100 focus:border-neutral-400 focus:outline-none">
                @error('email') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium">Kata sandi</label>
                <input id="password" name="password" type="password"
                       class="mt-1 w-full rounded-lg border border-neutral-700 bg-neutral-800 px-3 py-2 text-neutral-100 focus:border-neutral-400 focus:outline-none">
                @error('password') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-neutral-400">
                <input type="checkbox" name="remember" value="1" class="rounded border-neutral-600 bg-neutral-800">
                Ingat saya
            </label>

            <button type="submit"
                    class="w-full rounded-lg bg-white px-4 py-2.5 font-medium text-neutral-900 hover:bg-neutral-200">
                Masuk
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-neutral-400">
            Belum punya akun staf?
            <a href="{{ route('admin.register') }}" class="font-medium text-white underline">Daftar</a>
        </p>

        <p class="mt-2 text-center text-sm text-neutral-400">
            Pelanggan?
            <a href="{{ route('login') }}" class="font-medium text-white underline">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
