@extends('layouts.app')

@section('judul', 'Panel')

@section('isi')

<div class="pb-baris pb-baris--rata">
    <div>
        <h1 style="margin-bottom:4px">Panel {{ auth()->user()->labelPeran() }}</h1>
        <p class="pb-timpa" style="margin:0">
            Halaman ini dijaga <span class="pb-angka">role:admin,operator</span>.
            Anda lolos karena peran Anda <span class="pb-angka">{{ auth()->user()->role }}</span>.
        </p>
    </div>
    <span class="pb-lencana pb-lencana--cyan">
        <x-ikon nama="panel" /> Terjaga
    </span>
</div>

<div class="pb-kisi" style="margin-top:32px">

    {{--
        data-angka dibaca praroroball.js saat halaman selesai dimuat, lalu
        angkanya dihitung naik dari 0 ke nilai itu. Isi awalnya ditulis 0
        supaya halaman tetap masuk akal kalau JavaScript dimatikan.

        data-polos mematikan awalan "Rp". Ketiga angka di sini adalah
        cacah, bukan uang.
    --}}
    <div class="pb-kartu pb-kartu--aksen">
        <p class="pb-label">Pengguna terdaftar</p>
        <p class="pb-harga pb-harga--besar pb-harga--netral" data-polos data-angka="{{ $jumlahPengguna }}">0</p>
    </div>

    <div class="pb-kartu pb-kartu--aksen">
        <p class="pb-label">Kategori layanan</p>
        <p class="pb-harga pb-harga--besar pb-harga--netral" data-polos data-angka="{{ $jumlahKategori }}">0</p>
    </div>

    <div class="pb-kartu pb-kartu--aksen">
        <p class="pb-label">Pesanan masuk</p>
        <p class="pb-harga pb-harga--besar pb-harga--netral" data-polos data-angka="{{ $jumlahPesanan }}">0</p>
    </div>

</div>

<div class="pb-kartu" style="margin-top:24px">
    <p class="pb-label">Sebaran peran</p>
    <table class="pb-tabel">
        <thead>
            <tr><th>Peran</th><th class="kanan">Jumlah</th></tr>
        </thead>
        <tbody>
            @foreach ($perPeran as $peran => $jumlah)
                <tr>
                    <td>{{ App\Models\User::ROLE_LABEL[$peran] ?? $peran }}</td>
                    <td class="kanan pb-angka">{{ angka($jumlah) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<p class="pb-kecil pb-samar" style="margin-top:24px">
    Panel yang sesungguhnya dibangun di Tahap 17. Halaman ini hanya bukti
    bahwa penjagaan peran sudah bekerja.
</p>

@endsection
