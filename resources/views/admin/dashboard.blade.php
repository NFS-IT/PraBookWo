@extends('layouts.app')

@section('judul', 'Dasbor Staf — PraBookWo')

@section('konten')
<div class="mx-auto max-w-3xl px-4 py-16">
    <div class="rounded-xl bg-white p-8 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-widest text-neutral-400">Area Staf</p>
        <h1 class="mt-1 text-2xl font-semibold">Halo, {{ auth()->user()->name }}</h1>
        <p class="mt-1 text-sm text-neutral-500">Masuk sebagai {{ auth()->user()->labelPeran() }}.</p>

        @if (auth()->user()->isAdmin())
            <a href="{{ route('admin.pengguna.create') }}"
               class="mt-6 inline-block rounded-lg bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-neutral-700">
                Kelola akun staf
            </a>
        @endif

        {{-- Dasbor sebenarnya (antrean produksi, daftar pesanan) menyusul di tahap berikutnya. --}}

        <form method="POST" action="{{ route('logout') }}" class="mt-8">
            @csrf
            <button type="submit" class="rounded-lg border border-neutral-300 px-4 py-2 text-sm hover:bg-neutral-50">
                Keluar
            </button>
        </form>
    </div>
</div>
@endsection
