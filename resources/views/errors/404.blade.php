@extends('layouts.app')

@section('judul', 'Tidak ditemukan')

@section('isi')

<div class="pb-kartu" style="max-width:560px; margin:48px auto; text-align:center">

    <p class="pb-harga pb-harga--besar pb-harga--netral" style="margin:0">404</p>

    <h1 style="margin:8px 0 12px">Halaman tidak ditemukan</h1>

    <p class="pb-timpa" style="margin-inline:auto">
        Alamatnya mungkin salah ketik, atau layanan yang Anda cari sudah
        tidak ditampilkan lagi.
    </p>

    <div class="pb-baris" style="justify-content:center; margin-top:24px">
        <a href="{{ route('beranda') }}" class="pb-tombol pb-tombol--utama">
            <x-ikon nama="panah" /> Lihat semua layanan
        </a>
    </div>

</div>

@endsection
