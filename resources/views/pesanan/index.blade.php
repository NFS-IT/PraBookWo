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

                            <div class="pb-baris" style="gap:6px">
                                {{--
                                    Lencana return — Tahap 16.

                                    Ditampilkan di samping lencana status supaya
                                    pelanggan tahu pengajuannya sedang ditinjau
                                    tanpa harus membuka halaman detail.

                                    $order->returns sudah di-eager load
                                    MyOrderController, jadi first() di sini
                                    menyaring koleksi di memori dan tidak
                                    menembak query baru per kartu.
                                --}}
                                @php
                                    $returBerjalan = $order->returns->first(fn ($r) => in_array($r->status, [
                                        App\Models\OrderReturn::STATUS_DIAJUKAN,
                                        App\Models\OrderReturn::STATUS_DISETUJUI,
                                    ], true));
                                @endphp

                                @if ($returBerjalan)
                                    <span class="pb-lencana pb-lencana--{{ $returBerjalan->warnaStatus() }}">
                                        <x-ikon nama="balik" /> Return {{ $returBerjalan->labelStatus() }}
                                    </span>
                                @endif

                                <span class="pb-lencana pb-lencana--{{ $order->warnaStatus() }}">
                                    {{ $order->labelStatus() }}
                                </span>
                            </div>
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

                        {{--
                            Kemajuan produksi dan kurir — Tahap 14 dan 15.

                            Mode ringkas dipakai di sini (empat titik berwarna
                            saja) supaya kartu pesanan tidak jadi terlalu
                            tinggi. Versi lengkap dengan nama tahap ada di
                            halaman detail.
                        --}}
                        <div class="pb-baris pb-baris--rata" style="margin-bottom:12px">
                            <x-tahap-produksi :tahap="$order->productionStages" ringkas />

                            @if ($order->shipmentTerakhir)
                                <span class="pb-kecil pb-samar">
                                    <x-ikon nama="kirim" /> {{ $order->shipmentTerakhir->courier }}
                                    @if ($order->shipmentTerakhir->tracking_number)
                                        &middot;
                                        <span class="pb-angka">{{ $order->shipmentTerakhir->tracking_number }}</span>
                                    @endif
                                </span>
                            @endif
                        </div>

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
