@extends('layouts.app')

@section('judul', 'Pesanan Saya')

@section('isi')

<div class="pb-wadah">
    <div class="pb-isi">

        <section class="pb-bagian">
            <p class="pb-label">Area pelanggan</p>

            <h1 class="pb-utama pb-utama--neon">
                Pesanan Saya
            </h1>

            <p class="pb-teks-lemah">
                Pantau perjalanan pesanan dan pembayaranmu di sini.
            </p>
        </section>

        @if ($orders->isEmpty())
            <div class="pb-kartu">
                <p class="pb-label">Belum ada pesanan</p>

                <h2>Pesanan pertamamu menunggu ✨</h2>

                <p class="pb-teks-lemah">
                    Yuk, pilih layanan percetakan dan mulai buat pesanan.
                </p>

                <a href="{{ route('beranda') }}"
                   class="pb-tombol pb-tombol--utama">
                    Jelajahi Layanan
                </a>
            </div>
        @else

            <div class="pb-kisi-2">
                @foreach ($orders as $order)
                    <article class="pb-kartu pb-kartu--naik">

                        <div class="pb-baris">
                            <div>
                                <p class="pb-label">Kode Pesanan</p>

                                <h2 class="pb-angka">
                                    {{ $order->order_code }}
                                </h2>
                            </div>

                            <span class="pb-lencana pb-lencana--{{ $order->warnaStatus() }}">
                                {{ $order->labelStatus() }}
                            </span>
                        </div>

                        <div class="pb-divider"></div>

                        <p class="pb-teks-lemah">
                            {{ $order->items->count() }} jenis produk
                        </p>

                        <div class="pb-baris">
                            <span>Total Pesanan</span>

                            <strong class="pb-angka">
                                Rp{{ number_format($order->total, 0, ',', '.') }}
                            </strong>
                        </div>

                        <div class="pb-baris">
                            <span>Sudah Dibayar</span>

                            <strong class="pb-angka">
                                Rp{{ number_format($order->totalDibayar(), 0, ',', '.') }}
                            </strong>
                        </div>

                        <div class="pb-divider"></div>

                        <a href="{{ route('pesanan.show', $order) }}"
   class="pb-tombol pb-tombol--utama"
   style="width: 100%; text-align: center;">
    Lihat Detail Pesanan
</a>

                    </article>
                @endforeach
            </div>

            <div style="margin-top: 24px;">
                {{ $orders->links() }}
            </div>
        @endif

    </div>
</div>

@endsection
