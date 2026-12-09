@extends('layouts.cetak')

@section('judul', 'Surat Jalan ' . $order->order_code)

@section('aksi')
    <a href="{{ route('panel.pengiriman.index') }}" class="tombol tombol--garis">Kembali ke Pengiriman</a>
@endsection

@section('isi')

{{--
    SURAT JALAN / INVOICE PENGIRIMAN — Tahap 15
    ==========================================================================

    Inilah "sistem pengiriman" yang dipakai: satu lembar yang dicetak,
    ditempel di paket, dan ditandatangani penerima. Tidak ada pelacakan GPS,
    tidak ada peta, tidak ada panggilan ke API kurir.

    Isinya dibagi empat bagian yang masing-masing punya pembaca berbeda:

      1. Pengirim & penerima   -> kurir, untuk mengantar
      2. Daftar barang         -> penerima, untuk memeriksa saat barang datang
      3. Ringkasan pembayaran  -> penerima, untuk tahu masih ada tagihan atau tidak
      4. Kotak tanda tangan    -> jadi bukti serah terima

    SEMUA ANGKA DI SINI DIBACA DARI SNAPSHOT, BUKAN DARI KATALOG

    category_name, base_price, dan unit_label diambil dari kolom di
    order_items — bukan lewat relasi ke service_categories. Jadi surat jalan
    ini tetap mencetak angka yang sama persis walaupun harga katalog sudah
    naik tiga kali atau kategorinya sudah dihapus admin.
--}}

{{--
    Identitas percetakan di kop dan di kotak Pengirim.

    Nama diambil dari config('app.name'), yang isinya APP_NAME di .env — bukan
    ditulis keras di sini. Kalau nama usaha berubah, satu baris di .env sudah
    cukup dan seluruh dokumen ikut benar.

    Alamatnya masih ditulis di berkas ini. Tempat yang benar untuk alamat
    adalah tabel pengaturan yang bisa disunting admin lewat web, dan itu
    bagian dari Tahap 17. Sampai tahap itu ada, ubah di sini.
--}}
@php
    $alamatPercetakan = ['Jl. Percetakan Negara No. 1', 'Jakarta Pusat'];
@endphp

<div class="kop">
    <div>
        <p class="kop__merek">{{ config('app.name') }}</p>
        <p class="kecil samar" style="margin:0">Layanan percetakan umum &mdash; buku, banner, dan lainnya</p>
    </div>
    <div class="kop__kanan">
        <h1>SURAT JALAN</h1>
        <p class="angka" style="margin:0">{{ $order->order_code }}</p>
        <p class="kecil samar" style="margin:0">Dicetak {{ waktu_id(now()) }}</p>
    </div>
</div>

{{-- ====================================================================
     1. Pengirim dan penerima
     ==================================================================== --}}
<div class="kolom-2">
    <div class="kotak">
        <p class="label">Pengirim</p>
        <p style="font-weight:700; margin:0 0 4px">{{ config('app.name') }}</p>
        <p class="kecil" style="margin:0">
            {!! implode('<br>', array_map('e', $alamatPercetakan)) !!}
        </p>
    </div>

    <div class="kotak">
        <p class="label">Penerima</p>
        <p style="font-weight:700; margin:0 0 4px">
            {{ $order->recipient_name ?? $order->user->name }}
        </p>
        <p class="kecil angka" style="margin:0 0 4px">
            {{ $order->recipient_phone ?? $order->user->phone ?? '—' }}
        </p>
        <p class="kecil" style="margin:0">
            {{ $order->shipping_address ?? $order->user->address ?? 'Alamat belum diisi.' }}
        </p>
    </div>
</div>

{{-- Data kiriman. --}}
<h2>Data Kiriman</h2>
<table>
    <tbody>
        <tr>
            <th style="width:30%">Kurir</th>
            <td>{{ $shipment->courier }}</td>
        </tr>
        <tr>
            <th>Nomor resi</th>
            <td class="angka">
                {{ $shipment->tracking_number ?? ($shipment->butuhResi() ? 'belum tersedia' : 'tidak berlaku — diambil sendiri') }}
            </td>
        </tr>
        <tr>
            <th>Status kiriman</th>
            <td>{{ $shipment->labelStatus() }}</td>
        </tr>
        <tr>
            <th>Tanggal kirim</th>
            <td class="angka">{{ $shipment->shipped_at ? waktu_id($shipment->shipped_at) : '—' }}</td>
        </tr>
        @if ($shipment->delivered_at)
            <tr>
                <th>Tanggal terima</th>
                <td class="angka">{{ waktu_id($shipment->delivered_at) }}</td>
            </tr>
        @endif
        @if ($shipment->note)
            <tr>
                <th>Catatan</th>
                <td>{{ $shipment->note }}</td>
            </tr>
        @endif
    </tbody>
</table>

{{-- ====================================================================
     2. Daftar barang — yang diperiksa penerima
     ==================================================================== --}}
<h2>Daftar Barang</h2>
<table>
    <thead>
        <tr>
            <th style="width:46%">Jenis &amp; Spesifikasi</th>
            <th class="kanan">Jumlah</th>
            <th class="kanan">Harga Satuan</th>
            <th class="kanan">Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td>
                    <strong>{{ $item->category_name }}</strong>
                    <p class="kecil samar angka" style="margin:2px 0 0">
                        {{ $item->ringkasanSpesifikasi() }}
                    </p>

                    {{-- Opsi yang dipilih, juga dari snapshot. Dicetak supaya
                         penerima bisa memeriksa "kertasnya memang HVS 80gr,
                         covernya memang soft cover" tanpa menelepon. --}}
                    @foreach ($item->options as $opsi)
                        <p class="kecil samar" style="margin:0">
                            &bull; {{ $opsi->group_name }}: {{ $opsi->value_name }}
                        </p>
                    @endforeach
                </td>
                <td class="kanan angka">
                    {{ angka($item->quantity) }} {{ $item->unit_label }}
                </td>
                <td class="kanan angka">{{ rupiah($item->unit_price) }}</td>
                <td class="kanan angka">{{ rupiah($item->line_total) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

{{-- ====================================================================
     3. Ringkasan pembayaran
     ====================================================================

     Sisa tagihan dihitung dari TABEL PAYMENTS, bukan dari kolom di orders.
     Lihat Order::sisaTagihan(). Yang tercetak di sini adalah angka kas —
     berapa yang betul-betul sudah masuk — bukan angka tagihan rencana.

     Bedanya penting di lembar yang dibawa kurir: kalau yang tercetak angka
     rencana, paket yang pelunasannya sudah masuk tetap terlihat seperti masih
     berhutang, dan kurir menagih orang yang sudah membayar.
     ==================================================================== --}}
<h2>Ringkasan Pembayaran</h2>
<table>
    <tbody>
        <tr>
            <th style="width:70%">Subtotal barang</th>
            <td class="kanan angka">{{ rupiah($order->subtotal) }}</td>
        </tr>
        <tr>
            <th>Ongkos kirim</th>
            <td class="kanan angka">{{ rupiah($order->shipping_cost) }}</td>
        </tr>
        <tr class="total">
            <td>Total pesanan</td>
            <td class="kanan angka">{{ rupiah($order->total) }}</td>
        </tr>
        <tr>
            <th>Sudah dibayar</th>
            <td class="kanan angka">{{ rupiah($order->totalDibayar()) }}</td>
        </tr>
        <tr class="total">
            <td>{{ $order->lunas() ? 'LUNAS' : 'Sisa yang harus dibayar' }}</td>
            <td class="kanan angka">
                {{ $order->lunas() ? '—' : rupiah($order->sisaTagihan()) }}
            </td>
        </tr>
    </tbody>
</table>

@unless ($order->lunas())
    <p class="kecil" style="margin-top:12px; font-weight:700">
        Paket ini masih memiliki sisa tagihan {{ rupiah($order->sisaTagihan()) }}.
        Mohon diselesaikan sesuai kesepakatan.
    </p>
@endunless

{{-- ====================================================================
     4. Bukti serah terima
     ==================================================================== --}}
<div class="ttd">
    <div>
        <p class="label">Diserahkan oleh</p>
        <p class="kecil samar" style="margin:0">Petugas {{ config('app.name') }}</p>
        <div class="ttd__garis">Nama &amp; tanda tangan</div>
    </div>
    <div>
        <p class="label">Diterima oleh</p>
        <p class="kecil samar" style="margin:0">
            {{ $order->recipient_name ?? $order->user->name }}
        </p>
        <div class="ttd__garis">Nama, tanggal &amp; tanda tangan</div>
    </div>
</div>

<p class="kecil samar" style="margin-top:24px">
    Barang yang sudah diterima dan ditandatangani tetap bisa diajukan return
    lewat halaman pesanan, dengan alasan cacat cetak, tidak sesuai spesifikasi,
    rusak dalam pengiriman, atau jumlah kurang.
</p>

@endsection
