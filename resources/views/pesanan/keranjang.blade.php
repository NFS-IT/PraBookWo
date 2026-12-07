
@extends('layouts.app')

@section('judul', 'Keranjang Pesanan')

@section('isi')

<div class="pb-baris pb-baris--rata" style="margin-bottom: 24px">
    <div>
        <p class="pb-label">TRANSAKSI PELANGGAN</p>
        <h1 class="pb-utama pb-utama--neon">Keranjang Saya</h1>
        <p class="pb-timpa">
            Periksa pesananmu sebelum melanjutkan ke checkout.
        </p>
    </div>

    <a href="{{ route('beranda') }}" class="pb-tombol pb-tombol--kedua">
        ← Lanjut Belanja
    </a>
</div>

<div class="pb-kartu">
    <div class="pb-baris pb-baris--rata">
        <div>
            <p class="pb-label">KODE PESANAN</p>
            <h3 class="pb-angka">{{ $order->order_code }}</h3>
        </div>

        <span class="pb-lencana pb-lencana--abu">
            Keranjang
        </span>
    </div>

    <hr style="border: 0; border-top: 1px solid var(--pb-garis); margin: 20px 0">

    @if ($order->items->isEmpty())

        <div style="text-align: center; padding: 40px 16px">
            <div style="font-size: 3rem; margin-bottom: 16px">🛒</div>

            <h2>Keranjang masih kosong</h2>

            <p class="pb-timpa" style="margin-inline: auto">
                Sepertinya kamu belum memilih layanan cetak.
                Yuk, temukan layanan yang kamu butuhkan!
            </p>

            <a href="{{ route('beranda') }}" class="pb-tombol pb-tombol--utama">
                Jelajahi Layanan
            </a>
        </div>

    @else

        <div style="overflow-x: auto">
            <table class="pb-tabel">
                <thead>
                    <tr>
                        <th>LAYANAN</th>
                        <th>SPESIFIKASI</th>
                        <th class="kanan">JUMLAH</th>
                        <th class="kanan">TOTAL</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->category_name }}</strong>
                            </td>

                            <td>
                                <span class="pb-kecil pb-timpa">
                                    {{ $item->ringkasanSpesifikasi() }}
                                </span>
                            </td>

                            <td class="kanan">
                                {{ angka($item->quantity) }}
                            </td>

                            <td class="kanan">
                                {{ rupiah($item->line_total) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="display: flex; justify-content: flex-end; margin-top: 24px">
            <div style="width: 100%; max-width: 320px">
                <div class="pb-baris pb-baris--rata">
                    <span class="pb-timpa">Subtotal</span>
                    <strong class="pb-angka">{{ rupiah($order->subtotal) }}</strong>
                </div>

                <div class="pb-baris pb-baris--rata" style="margin-top: 12px">
                    <span class="pb-timpa">Ongkos kirim</span>
                    <strong class="pb-angka">{{ rupiah($order->shipping_cost) }}</strong>
                </div>

                <hr style="border: 0; border-top: 1px solid var(--pb-garis); margin: 16px 0">

                <div class="pb-baris pb-baris--rata">
                    <strong>Total</strong>
                    <span class="pb-harga">{{ rupiah($order->total) }}</span>
                </div>

<hr style="border: 0; border-top: 1px solid var(--pb-garis); margin: 24px 0">

<div>
    <p class="pb-label">KIRIM PESANAN</p>
    <h2>Data Penerima</h2>
    <p class="pb-timpa">
        Pastikan informasi penerima dan alamat pengiriman sudah benar.
    </p>
</div>

<form action="{{ route('pesanan.checkout') }}" method="POST">
    @csrf

    <div style="margin-top: 20px">
        <label for="recipient_name">Nama Penerima</label>
        <input
            type="text"
            id="recipient_name"
            name="recipient_name"
            value="{{ old('recipient_name', auth()->user()->name) }}"
            required
            maxlength="100"
        >
    </div>

    <div style="margin-top: 16px">
        <label for="recipient_phone">Nomor Telepon</label>
        <input
            type="text"
            id="recipient_phone"
            name="recipient_phone"
            value="{{ old('recipient_phone', auth()->user()->phone) }}"
            required
            maxlength="20"
        >
    </div>

    <div style="margin-top: 16px">
        <label for="shipping_address">Alamat Pengiriman</label>
        <textarea
            id="shipping_address"
            name="shipping_address"
            rows="4"
            required
            maxlength="1000"
        >{{ old('shipping_address', auth()->user()->address) }}</textarea>
    </div>

    <div style="display: flex; justify-content: flex-end; margin-top: 24px">
        <button type="submit" class="pb-tombol pb-tombol--utama">
            Kirim Pesanan →
        </button>
    </div>
</form>

            </div>
        </div>

    @endif
</div>

@endsection
