@extends('layouts.app')

@section('judul', 'Layanan Percetakan')

@section('isi')

    {{-- ================================================================
         HERO
         ================================================================ --}}
    <section class="pb-bagian">
        <p class="pb-label">Percetakan digital & offset</p>

        <h1 class="pb-utama pb-utama--neon">
            Cetak apa pun,<br>harganya kelihatan sejak awal.
        </h1>

        <p class="pb-timpa">
            Buku, banner, poster, kartu nama, sampai stiker label. Pilih
            spesifikasinya, lihat estimasinya langsung, baru pesan. Tidak perlu
            menunggu balasan chat cuma untuk tahu harga.
        </p>

        <div class="pb-baris">
            <a href="#katalog" class="pb-tombol pb-tombol--utama">
                <x-ikon nama="hitung" /> Lihat Harga
            </a>
            <a href="#alur" class="pb-tombol pb-tombol--garis">
                <x-ikon nama="info" /> Cara Pesan
            </a>
        </div>
    </section>

    {{-- ================================================================
         KATALOG
         ================================================================ --}}
    <section class="pb-bagian" id="katalog">
        <h2>Layanan kami</h2>
        <p class="pb-timpa">
            {{ $kategori->count() }} jenis layanan, masing-masing dengan pilihan
            bahan dan finishing sendiri.
        </p>

        <div class="pb-kisi">
            @forelse ($kategori as $k)
                {{--
                    style="--aksen: ..." mengisi variabel CSS dari kolom
                    accent_color di database. Garis atas kartu, warna ikon,
                    dan pendar saat disentuh semuanya mengikuti nilai itu.

                    Jadi kalau admin menambah kategori "Undangan" berwarna
                    hijau lewat panel nanti, kartunya langsung hijau tanpa
                    satu baris CSS pun ditambahkan.

                    Kelas pb-masuk membuat kartu muncul berurutan saat
                    halaman dibuka.
                --}}
                <a href="{{ route('layanan.detail', $k) }}"
                   class="pb-kartu pb-kartu--aksen pb-masuk"
                   style="--aksen: {{ $k->accent_color }}">

                    <span class="pb-ikon-bulat">
                        <x-ikon :nama="$k->namaIkon()" class="pb-ikon pb-ikon--kartu" />
                    </span>

                    <h3 class="pb-kartu__judul" style="margin-top:16px">{{ $k->name }}</h3>

                    <p class="pb-kecil pb-timpa">{{ $k->description }}</p>

                    <p class="pb-kecil pb-samar">
                        {{ $k->optionGroups->count() }} pilihan spesifikasi &middot;
                        minimal {{ angka($k->min_quantity) }} {{ $k->unit_label }}
                    </p>

                    <div class="pb-kartu__kaki pb-baris pb-baris--rata">
                        <span class="pb-harga" style="font-size:1.25rem">
                            {{ rupiah($k->base_price) }}
                        </span>
                        <span class="pb-label">
                            {{ $k->labelHargaDasar() }} <x-ikon nama="panah" />
                        </span>
                    </div>
                </a>
            @empty
                {{--
                    @forelse menyediakan blok @empty untuk koleksi kosong.
                    Layar kosong bukan kegagalan — dia kesempatan memberi tahu
                    orang apa yang harus dilakukan berikutnya.
                --}}
                <div class="pb-kartu">
                    <h3 class="pb-kartu__judul">Katalog masih kosong</h3>
                    <p class="pb-kecil pb-timpa">
                        Belum ada layanan yang aktif. Jalankan
                        <span class="pb-angka">php artisan db:seed</span>
                        untuk mengisinya dengan katalog contoh.
                    </p>
                </div>
            @endforelse
        </div>
    </section>

    {{-- ================================================================
         ALUR TUJUH TAHAP
         ================================================================
         Penomoran dipakai di sini karena isinya memang urutan yang harus
         dilalui berurutan — bukan sekadar daftar yang diberi angka supaya
         terlihat rapi.
         ================================================================ --}}
    <section class="pb-bagian" id="alur">
        <h2>Tujuh tahap, dari pesan sampai beres</h2>
        <p class="pb-timpa">
            Tiap pesanan melewati urutan yang sama, dan Anda bisa melihat posisinya
            kapan saja di halaman pelacakan.
        </p>

        <div class="pb-kisi">
            @foreach ([
                ['daftar',     'Registrasi',  'Buat akun sekali, dipakai untuk semua pesanan berikutnya.'],
                ['pesan',      'Pemesanan',   'Pilih layanan, isi spesifikasi, lihat estimasi harganya langsung.'],
                ['konsultasi', 'Konsultasi',  'Diskusikan detail teknis dengan admin sebelum produksi dimulai.'],
                ['uang',       'Pembayaran',  'DP 50% untuk memulai produksi, pelunasan sebelum barang dikirim.'],
                ['produksi',   'Produksi',    'Pracetak, cetak, finishing, dan quality control.'],
                ['kirim',      'Pengiriman',  'Nomor resi diberikan begitu barang diserahkan ke kurir.'],
                ['balik',      'Return',      'Ada yang tidak sesuai? Ajukan return untuk cetak ulang atau refund.'],
            ] as $i => [$ikon, $judul, $isi])
                <div class="pb-kartu pb-kartu--rapat">
                    <div class="pb-baris" style="gap:12px">
                        <span class="pb-angka pb-harga" style="font-size:1.5rem">{{ $i + 1 }}</span>
                        <x-ikon :nama="$ikon" class="pb-ikon pb-ikon--besar" style="color: var(--pb-cyan)" />
                    </div>
                    <h4 style="margin:12px 0 4px">{{ $judul }}</h4>
                    <p class="pb-kecil pb-timpa" style="margin:0">{{ $isi }}</p>
                </div>
            @endforeach
        </div>
    </section>

@endsection
