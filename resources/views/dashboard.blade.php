@extends('layouts.app')

@section('judul', 'Dashboard — PraBookWo')

@section('konten')
<div class="mx-auto max-w-2xl px-4 py-16">
    <div class="rounded-xl bg-white p-8 shadow-sm">
        <h1 class="text-2xl font-semibold">Halo, {{ auth()->user()->name }}</h1>

        <dl class="mt-6 space-y-2 text-sm">
            <div class="flex gap-2">
                <dt class="w-28 text-neutral-500">Email</dt>
                <dd>{{ auth()->user()->email }}</dd>
            </div>
            <div class="flex gap-2">
                <dt class="w-28 text-neutral-500">Peran</dt>
                <dd class="font-medium">{{ auth()->user()->labelPeran() }}</dd>
            </div>
        </dl>

        {{-- Halaman sementara. Nanti diganti dashboard per peran di tahap berikutnya. --}}

        <form method="POST" action="{{ route('logout') }}" class="mt-8">
            @csrf
            <button type="submit" class="rounded-lg border border-neutral-300 px-4 py-2 text-sm hover:bg-neutral-50">
                Keluar
            </button>
        </form>
    </div>
</div>
@endsection
