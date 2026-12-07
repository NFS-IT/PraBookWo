
@extends('layouts.app')

@section('judul', 'Detail Pesanan')

@section('isi')

<div class="pb-wadah">
    <div class="pb-isi">

        {{-- HEADER --}}
        <section class="pb-bagian">
            <a href="{{ route('pesanan.index') }}" class="pb-teks-lemah">
                ← Kembali ke Pesanan Saya
            </a>

            <p class="pb-label" style="margin-top: 20px;">
                Invoice / Detail transaksi
            </p>

            <h1 class="pb-utama pb-utama--neon">
                Rincian Pesanan
            </h1>

            <p class="pb-teks-lemah">
                Kode Pesanan: {{ $order->order_code }}
            </p>

            <span class="pb-lencana pb-lencana--{{ $order->warnaStatus() }}">
                {{ $order->labelStatus() }}
            </span>
        </section>

        {{-- RINCIAN PRODUK --}}
        <section class="pb-kartu pb-bagian">
            <h2>Rincian Produk</h2>

            @foreach ($order->items as $item)
                @php
                    $pengaliMode = match ($item->pricing_mode) {
                        'per_halaman' => max(1, (int) $item->pages),
                        'per_luas' => max(0.0001, luas_m2($item->width_cm, $item->height_cm)),
                        default => 1,
                    };

                    $tambahanPerUnit = 0;
                    $tambahanTetap = 0;
                    $pengaliOpsi = 1;

                    foreach ($item->options as $option) {
                        $nilai = (float) $option->modifier_value;

                        switch ($option->modifier_type) {
                            case 'add_unit':
                                $tambahanPerUnit += $nilai;
                                break;

                            case 'add_flat':
                                $tambahanTetap += $nilai;
                                break;

                            case 'multiply':
                                $pengaliOpsi *= $nilai;
                                break;
                        }
                    }

                    $hargaDasar = (float) $item->base_price;

                    $hargaSebelumPengali =
                        ($hargaDasar + $tambahanPerUnit) * $pengaliMode
                        + $tambahanTetap;

                    $hargaSatuanHitung = round(
                        $hargaSebelumPengali * $pengaliOpsi,
                        2
                    );

                    $diskon = (float) $item->discount_amount;
                @endphp

                <div class="pb-divider"></div>

                {{-- NAMA PRODUK --}}
                <div class="pb-baris">
                    <div>
                        <p class="pb-label">Produk {{ $loop->iteration }}</p>
                        <h3>{{ $item->category_name }}</h3>

                        <p class="pb-teks-lemah">
                            {{ $item->ringkasanSpesifikasi() }}
                        </p>
                    </div>
                </div>

                {{-- RUMUS HARGA --}}
                <div style="margin-top: 16px;">
                    <p class="pb-label">Rincian Perhitungan Harga</p>

                    <div class="pb-baris">
                        <span class="pb-teks-lemah">Harga dasar</span>
                        <strong>{{ rupiah($hargaDasar) }}</strong>
                    </div>

                    @if ($item->pricing_mode === 'per_halaman')
                        <div class="pb-baris">
                            <span class="pb-teks-lemah">Jumlah halaman</span>
                            <strong>× {{ angka($pengaliMode) }}</strong>
                        </div>
                    @elseif ($item->pricing_mode === 'per_luas')
                        <div class="pb-baris">
                            <span class="pb-teks-lemah">Luas cetak</span>
                            <strong>{{ angka($pengaliMode, 4) }} m²</strong>
                        </div>
                    @endif

                    @if ($item->options->isNotEmpty())
                        <p class="pb-label" style="margin-top: 14px;">
                            Pilihan dan Tambahan Biaya
                        </p>

                        @foreach ($item->options as $option)
    <div style="margin-bottom: 10px;">
        <p>
            <strong>{{ $option->group_name }}</strong>
        </p>

        <p>
            {{ $option->value_name }}
        </p>

        <small class="pb-teks-lemah">
            {{ $option->labelEfek($item->pricing_mode) }}
        </small>
    </div>
@endforeach

                        @if ($tambahanPerUnit > 0)
                            <div class="pb-baris">
                                <span class="pb-teks-lemah">
                                    Total tambahan per unit
                                </span>
                                <strong>{{ rupiah($tambahanPerUnit) }}</strong>
                            </div>
                        @endif

                        @if ($tambahanTetap > 0)
                            <div class="pb-baris">
                                <span class="pb-teks-lemah">
                                    Total tambahan tetap
                                </span>
                                <strong>{{ rupiah($tambahanTetap) }}</strong>
                            </div>
                        @endif

                        @if ($pengaliOpsi != 1)
                            <div class="pb-baris">
                                <span class="pb-teks-lemah">
                                    Pengali pilihan
                                </span>
                                <strong>× {{ angka($pengaliOpsi, 4) }}</strong>
                            </div>
                        @endif
                    @endif

                    <div class="pb-divider"></div>

                    <div class="pb-baris">
                        <span>Harga satuan hasil perhitungan</span>
                        <strong>{{ rupiah($hargaSatuanHitung) }}</strong>
                    </div>

                    <div class="pb-baris">
                        <span>Jumlah pesanan</span>
                        <strong>× {{ angka($item->quantity) }}</strong>
                    </div>

                    <div class="pb-baris">
                        <span>Subtotal sebelum diskon</span>
                        <strong>
                            {{ rupiah($hargaSatuanHitung * $item->quantity) }}
                        </strong>
                    </div>

                    @if ($diskon > 0)
                        <div class="pb-baris">
                            <span class="pb-teks-lemah">
                                Diskon ({{ angka($item->discount_percent, 0) }}%)
                            </span>
                            <strong>
                                -{{ rupiah($diskon) }}
                            </strong>
                        </div>
                    @endif

                    <div class="pb-baris">
                        <strong>Total produk</strong>
                        <strong class="pb-angka">
                            {{ rupiah($item->line_total) }}
                        </strong>
                    </div>
                </div>

                {{-- CATATAN PRODUK --}}
                @if ($item->notes)
                    <p class="pb-teks-lemah" style="margin-top: 12px;">
                        Catatan: {{ $item->notes }}
                    </p>
                @endif
            @endforeach
        </section>

        {{-- RINGKASAN TAGIHAN --}}
        <section class="pb-kartu pb-bagian">
            <p class="pb-label">Ringkasan Invoice</p>
            <h2>Total Tagihan</h2>

            @foreach ($order->items as $item)
                <div class="pb-baris">
                    <span>{{ $item->category_name }}</span>
                    <strong>{{ rupiah($item->line_total) }}</strong>
                </div>
            @endforeach

            <div class="pb-divider"></div>

            <div class="pb-baris">
                <span>Subtotal produk</span>
                <strong>{{ rupiah($order->subtotal) }}</strong>
            </div>

            <div class="pb-baris">
                <span>Biaya pengiriman</span>
                <strong>{{ rupiah($order->shipping_cost) }}</strong>
            </div>

            <div class="pb-divider"></div>

            <div class="pb-baris">
                <h3>Total Pesanan</h3>
                <strong class="pb-angka" style="font-size: 1.3rem;">
                    {{ rupiah($order->total) }}
                </strong>
            </div>
            <hr>

<h3>Informasi Pengiriman</h3>

<p>
    Nama penerima:
    {{ $order->recipient_name ?? '-' }}
</p>

<p>
    Nomor telepon:
    {{ $order->recipient_phone ?? '-' }}
</p>

<p>
    Alamat:
    {{ $order->shipping_address ?? '-' }}
</p>

<p>
    Catatan pesanan:
    {{ $order->notes ?? '-' }}
</p>
        </section>

        {{-- INFORMASI PENERIMA --}}
        <section class="pb-kartu pb-bagian">
            <h2>Informasi Penerima</h2>

            <div class="pb-baris">
                <span class="pb-teks-lemah">Nama Penerima</span>
                <strong>{{ $order->recipient_name ?? '-' }}</strong>
            </div>

            <div class="pb-baris">
                <span class="pb-teks-lemah">Nomor Telepon</span>
                <strong>{{ $order->recipient_phone ?? '-' }}</strong>
            </div>

            <div style="margin-top: 12px;">
                <p class="pb-label">Alamat Pengiriman</p>
                <p>{{ $order->shipping_address ?? 'Belum tersedia' }}</p>
            </div>

            @if ($order->notes)
                <div style="margin-top: 12px;">
                    <p class="pb-label">Catatan Pesanan</p>
                    <p>{{ $order->notes }}</p>
                </div>
            @endif
        </section>

        {{-- PEMBAYARAN --}}
        <section class="pb-kartu pb-bagian">
            <h2>Status Pembayaran</h2>

            <div class="pb-baris">
                <span>Total Pesanan</span>
                <strong>{{ rupiah($order->total) }}</strong>
            </div>

            <div class="pb-baris">
                <span>Total Dibayar</span>
                <strong class="pb-angka">
                    {{ rupiah($order->totalDibayar()) }}
                </strong>
            </div>

            <div class="pb-baris">
                <span>Sisa Tagihan</span>
                <strong>
                    {{ rupiah($order->sisaTagihan()) }}
                </strong>
            </div>

            <div class="pb-divider"></div>

            <a href="{{ route('pembayaran.show', $order) }}"
               class="pb-tombol pb-tombol--utama"
               style="width: 100%; text-align: center;">
                Lihat Pembayaran & Upload Bukti Transfer
            </a>
        </section>

    </div>
</div>

@endsection
