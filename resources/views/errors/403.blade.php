@extends('layouts.app')

@section('judul', 'Tidak diizinkan')

@section('isi')

<div class="pb-kartu pb-kartu--aksen" style="max-width:560px; margin:48px auto; text-align:center">

    <p class="pb-harga pb-harga--besar pb-harga--netral" style="margin:0">403</p>

    <h1 style="margin:8px 0 12px">Halaman ini bukan untuk Anda</h1>

    {{--
        $exception->getMessage() berisi pesan yang ditulis abort() di
        RoleMiddleware: "Halaman ini hanya untuk admin atau operator."
        Laravel menyediakan variabel itu di setiap view error.

        ?: memberi kalimat cadangan kalau abort() dipanggil tanpa pesan di
        tempat lain. Tanpa itu, halaman ini bisa tampil dengan judul tanpa
        penjelasan apa pun.
    --}}
    <p class="pb-timpa" style="margin-inline:auto">
        {{ $exception->getMessage() ?: 'Akun Anda tidak punya izin untuk membuka halaman ini.' }}
    </p>

    <div class="pb-baris" style="justify-content:center; margin-top:24px">
        <a href="{{ route('beranda') }}" class="pb-tombol pb-tombol--utama">
            <x-ikon nama="panah" /> Kembali ke beranda
        </a>
    </div>

</div>

@endsection
