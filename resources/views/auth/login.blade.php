@extends('layouts.app')

@section('judul', 'Masuk — PraBookWo')

@section('konten')
<div class="flex min-h-screen items-center justify-center px-4 py-10">
    <div class="w-full max-w-md rounded-xl bg-white p-8 shadow-sm">
        <h1 class="text-2xl font-semibold">Masuk</h1>
        <p class="mt-1 text-sm text-neutral-500">Halaman masuk pelanggan.</p>

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4" novalidate>
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autofocus
                       class="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 focus:border-neutral-900 focus:outline-none">
                @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium">Kata sandi</label>
                <input id="password" name="password" type="password"
                       class="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 focus:border-neutral-900 focus:outline-none">
                @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-neutral-600">
                <input type="checkbox" name="remember" value="1" class="rounded border-neutral-300">
                Ingat saya
            </label>

            <button type="submit"
                    class="w-full rounded-lg bg-neutral-900 px-4 py-2.5 font-medium text-white hover:bg-neutral-700">
                Masuk
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-neutral-500">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-medium text-neutral-900 underline">Daftar</a>
        </p>

        <p class="mt-2 text-center text-sm text-neutral-400">
            Admin atau operator?
            <a href="{{ route('admin.login') }}" class="underline">Masuk lewat halaman staf</a>
        </p>
    </div>
</div>
@endsection
