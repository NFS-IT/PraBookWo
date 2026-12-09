
@extends('layouts.app')

@section('judul', 'Dashboard Admin')

@section('isi')
<div class="pb-wadah">
    <div class="pb-isi">

        {{-- HEADER --}}
        <section class="pb-bagian">
            <p class="pb-label">PUSAT KENDALI ADMIN</p>

            <h1 class="pb-utama pb-utama--neon">
                Dashboard Admin
            </h1>

            <p class="pb-teks-lemah">
                Pantau aktivitas pesanan dan pembayaran pelanggan.
            </p>
        </section>

        {{-- STATISTIK OPERASIONAL --}}
        <section class="pb-bagian">
            <div class="pb-kepala-bagian">
                <div>
                    <h2>Ringkasan Operasional</h2>
                    <p class="pb-teks-lemah">
                        Kondisi pesanan dan pembayaran saat ini.
                    </p>
                </div>
            </div>

            <div class="pb-kisi">

                <div class="pb-kartu pb-kartu--aksen">
                    <p class="pb-label">Total Pesanan</p>
                    <p class="pb-harga pb-harga--besar pb-harga--netral"
                       data-polos
                       data-angka="{{ $jumlahPesanan }}">
                        0
                    </p>
                </div>

                <div class="pb-kartu pb-kartu--aksen">
                    <p class="pb-label">Menunggu Konfirmasi</p>
                    <p class="pb-harga pb-harga--besar pb-harga--netral"
                       data-polos
                       data-angka="{{ $menungguKonfirmasi }}">
                        0
                    </p>
                </div>

                <div class="pb-kartu pb-kartu--aksen">
                    <p class="pb-label">Menunggu Verifikasi</p>
                    <p class="pb-harga pb-harga--besar pb-harga--netral"
                       data-polos
                       data-angka="{{ $menungguVerifikasi }}">
                        0
                    </p>
                </div>

                <div class="pb-kartu pb-kartu--aksen">
                    <p class="pb-label">Antrian Produksi</p>
                    <p class="pb-harga pb-harga--besar pb-harga--netral"
                       data-polos
                       data-angka="{{ $antrianProduksi }}">
                        0
                    </p>
                </div>

            </div>
        </section>

        {{-- ====================================================================
             OPERASIONAL TIGA MODUL — Tahap 14-16
             ====================================================================

             Empat angka yang menjawab "ada pekerjaan apa hari ini". Masing-masing
             kotak adalah tautan ke halaman yang mengerjakannya, bukan cuma angka —
             dasbor yang menampilkan "3 return perlu ditinjau" tanpa jalan ke sana
             memaksa admin mencari sendiri menunya.
             ==================================================================== --}}
        <section class="pb-bagian">
            <h2>Produksi, Pengiriman, dan Return</h2>

            <div class="pb-kisi">

                <a href="{{ route('panel.produksi.index') }}"
                   class="pb-kartu pb-kartu--aksen" style="color:inherit; --aksen: var(--pb-ungu)">
                    <p class="pb-label">Sedang di Produksi</p>
                    <p class="pb-harga pb-harga--besar pb-harga--netral"
                       data-polos data-angka="{{ $sedangProduksi }}">0</p>
                    <p class="pb-kecil pb-samar" style="margin:0">
                        Antrian dan yang sedang dikerjakan
                    </p>
                </a>

                @if (auth()->user()->isAdmin())
                    <a href="{{ route('panel.pengiriman.index') }}"
                       class="pb-kartu pb-kartu--aksen" style="color:inherit; --aksen: var(--pb-cyan)">
                        <p class="pb-label">Perlu Dikemas</p>
                        <p class="pb-harga pb-harga--besar pb-harga--netral"
                           data-polos data-angka="{{ $perluDikemas }}">0</p>
                        <p class="pb-kecil pb-samar" style="margin:0">
                            Lunas, menunggu surat jalan
                        </p>
                    </a>

                    <a href="{{ route('panel.pengiriman.index') }}"
                       class="pb-kartu pb-kartu--aksen" style="color:inherit; --aksen: var(--pb-cyan)">
                        <p class="pb-label">Dalam Perjalanan</p>
                        <p class="pb-harga pb-harga--besar pb-harga--netral"
                           data-polos data-angka="{{ $sedangDikirim }}">0</p>
                        <p class="pb-kecil pb-samar" style="margin:0">
                            Sudah di tangan kurir
                        </p>
                    </a>

                    <a href="{{ route('panel.retur.index') }}"
                       class="pb-kartu pb-kartu--aksen"
                       style="color:inherit; --aksen: var(--pb-{{ $returPerluDitinjau > 0 ? 'peach' : 'cyan' }})">
                        <p class="pb-label">Return Perlu Ditinjau</p>
                        <p class="pb-harga pb-harga--besar pb-harga--netral"
                           data-polos data-angka="{{ $returPerluDitinjau }}">0</p>
                        <p class="pb-kecil pb-samar" style="margin:0">
                            Pelanggan menunggu jawaban
                        </p>
                    </a>
                @endif

            </div>
        </section>

        {{-- AKSES CEPAT --}}
        <section class="pb-kartu pb-bagian">
            <div class="pb-kartu__isi">
                <h2>Pengelolaan Pesanan</h2>

                <p class="pb-teks-lemah">
                    Periksa pesanan masuk dan tindak lanjuti pembayaran pelanggan.
                </p>

                <a href="{{ route('panel.pesanan.index') }}"
                   class="pb-tombol pb-tombol--utama">
                    Kelola Pesanan
                </a>
            </div>
        </section>

        {{-- INFORMASI SISTEM --}}
        <section class="pb-bagian">
            <div class="pb-kepala-bagian">
                <div>
                    <h2>Informasi Sistem</h2>
                    <p class="pb-teks-lemah">
                        Ringkasan pengguna dan katalog layanan.
                    </p>
                </div>
            </div>

            <div class="pb-kisi">

                <div class="pb-kartu">
                    <p class="pb-label">Pengguna Terdaftar</p>
                    <p class="pb-harga pb-harga--besar pb-harga--netral"
                       data-polos
                       data-angka="{{ $jumlahPengguna }}">
                        0
                    </p>
                </div>

                <div class="pb-kartu">
                    <p class="pb-label">Kategori Layanan</p>
                    <p class="pb-harga pb-harga--besar pb-harga--netral"
                       data-polos
                       data-angka="{{ $jumlahKategori }}">
                        0
                    </p>
                </div>

            </div>
        </section>

        {{-- SEBARAN PERAN --}}
        <section class="pb-kartu pb-bagian">
            <div class="pb-kartu__isi">
                <h2>Pengguna Berdasarkan Peran</h2>

                <div class="pb-tabel-bungkus">
                    <table class="pb-tabel">
                        <thead>
                            <tr>
                                <th>Peran</th>
                                <th class="kanan">Jumlah</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($perPeran as $peran => $jumlah)
                                <tr>
                                    <td>
                                        {{ App\Models\User::ROLE_LABEL[$peran] ?? $peran }}
                                    </td>

                                    <td class="kanan pb-angka">
                                        {{ angka($jumlah) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

    </div>
</div>
@endsection
