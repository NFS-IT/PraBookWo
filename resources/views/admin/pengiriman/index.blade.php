@extends('layouts.app')

@section('judul', 'Pengiriman')

@section('isi')

{{--
    PENGIRIMAN — Tahap 15
    ==========================================================================

    Modul ini SENGAJA dibuat berbasis invoice / surat jalan, bukan pelacakan
    kurir. Tidak ada peta, tidak ada panggilan API, tidak ada perhitungan
    ongkir otomatis. Yang dikerjakan:

      1. catat paket dikemas, pakai kurir apa
      2. cetak surat jalan yang ditempel di paket
      3. catat nomor resi, lalu tanggal terima

    Alasannya ada di komentar ShipmentController. Singkatnya: surat jalan yang
    dicetak sendiri selalu bekerja, sedangkan integrasi kurir bisa mati justru
    saat dibutuhkan.

    Halaman ini dibagi beberapa daftar karena masing-masing menjawab
    pertanyaan yang berbeda, dan mencampurnya membuat pekerjaan hari ini
    tenggelam.
--}}

<div class="pb-baris pb-baris--rata">
    <div>
        <h1 style="margin-bottom:4px">Pengiriman</h1>
        <p class="pb-timpa" style="margin:0">
            Berbasis surat jalan. Kemas paket, cetak invoice, catat resi.
        </p>
    </div>
    <span class="pb-lencana pb-lencana--cyan">
        <x-ikon nama="kirim" /> {{ $siapKirim->count() }} perlu dikemas
    </span>
</div>

{{-- ====================================================================
     1. Siap dikirim — pekerjaan hari ini
     ==================================================================== --}}
<div class="pb-bagian" style="margin-top:32px">
    <h2>Siap Dikirim</h2>
    <p class="pb-kecil pb-samar">
        Produksi selesai dan pembayaran lunas. Paket menunggu dikemas.
    </p>

    @forelse ($siapKirim as $order)
        @php
            /*
             | Pengiriman yang sudah dibuat tapi belum diserahkan ke kurir.
             |
             | Satu pesanan bisa punya beberapa baris shipments — kiriman kedua
             | muncul kalau ada return yang diputuskan cetak ulang. Yang dicari
             | di sini adalah baris yang masih berstatus 'disiapkan', bukan yang
             | terakhir, karena baris terakhir bisa saja yang sudah diterima
             | dari kiriman sebelumnya.
             */
            $belumDiserahkan = $order->shipments
                ->firstWhere('status', App\Models\Shipment::STATUS_DISIAPKAN);
        @endphp

        <div class="pb-kartu" style="margin-bottom:16px">
            <div class="pb-baris pb-baris--rata">
                <div>
                    <p class="pb-angka" style="margin:0 0 2px; font-size:1.0625rem">
                        {{ $order->order_code }}
                    </p>
                    <p class="pb-kecil pb-samar" style="margin:0">
                        {{ $order->recipient_name ?? $order->user->name }}
                        @if ($order->recipient_phone)
                            &middot; <span class="pb-angka">{{ $order->recipient_phone }}</span>
                        @endif
                        &middot; {{ $order->items->count() }} item
                    </p>
                </div>

                <div class="pb-baris" style="gap:8px">
                    <span class="pb-lencana pb-lencana--{{ $order->warnaStatus() }}">
                        {{ $order->labelStatus() }}
                    </span>

                    @if (! $belumDiserahkan)
                        <a href="{{ route('panel.pengiriman.buat', $order) }}"
                           class="pb-tombol pb-tombol--utama pb-tombol--kecil">
                            <x-ikon nama="kirim" /> Kemas &amp; Buat Surat Jalan
                        </a>
                    @endif
                </div>
            </div>

            @if ($order->shipping_address)
                <div class="pb-kartu__kaki">
                    <p class="pb-label" style="margin-bottom:4px">Alamat pengiriman</p>
                    <p class="pb-kecil" style="margin:0">{{ $order->shipping_address }}</p>
                </div>
            @endif

            {{-- --------------------------------------------------------
                 Paket sudah dikemas: tinggal diserahkan ke kurir.

                 Formulir resi ditampilkan langsung di baris ini, bukan di
                 halaman terpisah. Isinya cuma satu kolom, dan admin
                 mengisinya sambil memegang struk dari kurir — membuka
                 halaman lain untuk satu kolom cuma menambah klik.
                 -------------------------------------------------------- --}}
            @if ($belumDiserahkan)
                <div class="pb-kartu pb-kartu--naik" style="margin-top:16px">
                    <div class="pb-baris pb-baris--rata" style="margin-bottom:12px">
                        <div>
                            <p class="pb-label" style="margin-bottom:2px">Sudah dikemas</p>
                            <p style="margin:0; font-weight:600">{{ $belumDiserahkan->courier }}</p>
                        </div>
                        <a href="{{ route('panel.pengiriman.invoice', $belumDiserahkan) }}"
                           target="_blank"
                           class="pb-tombol pb-tombol--garis pb-tombol--kecil">
                            <x-ikon nama="nota" /> Cetak Surat Jalan
                        </a>
                    </div>

                    <form method="POST" action="{{ route('panel.pengiriman.kirim', $belumDiserahkan) }}">
                        @csrf
                        <div class="pb-baris" style="gap:12px; align-items:flex-end">
                            <div class="pb-bidang" style="margin:0; flex:1; min-width:200px">
                                <label for="resi-{{ $belumDiserahkan->id }}">
                                    Nomor resi
                                    @unless ($belumDiserahkan->butuhResi())
                                        <span class="pb-samar">(tidak perlu — ambil sendiri)</span>
                                    @endunless
                                </label>
                                <input type="text"
                                       id="resi-{{ $belumDiserahkan->id }}"
                                       name="tracking_number"
                                       class="pb-input"
                                       value="{{ old('tracking_number', $belumDiserahkan->tracking_number) }}"
                                       placeholder="{{ $belumDiserahkan->butuhResi() ? 'Contoh: JNE1234567890' : 'Boleh dikosongkan' }}">
                            </div>
                            <button type="submit" class="pb-tombol pb-tombol--utama">
                                <x-ikon nama="panah" /> Serahkan ke Kurir
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    @empty
        <div class="pb-kartu">
            <p class="pb-samar" style="margin:0">Tidak ada paket yang perlu dikemas.</p>
        </div>
    @endforelse
</div>

{{-- ====================================================================
     2. Dalam perjalanan
     ==================================================================== --}}
<div class="pb-bagian">
    <h2>Dalam Perjalanan</h2>
    <p class="pb-kecil pb-samar">
        Biasanya pelanggan sendiri yang menandai barang diterima dari halaman
        pesanannya. Tombol di sini untuk pelanggan yang lupa atau memesan lewat
        telepon — keduanya memanggil proses yang sama.
    </p>

    @forelse ($diJalan as $order)
        @php $kiriman = $order->shipmentTerakhir; @endphp

        <div class="pb-kartu" style="margin-bottom:16px">
            <div class="pb-baris pb-baris--rata">
                <div>
                    <p class="pb-angka" style="margin:0 0 2px; font-size:1.0625rem">
                        {{ $order->order_code }}
                    </p>
                    <p class="pb-kecil pb-samar" style="margin:0">
                        {{ $kiriman?->courier }}
                        @if ($kiriman?->tracking_number)
                            &middot; resi <span class="pb-angka">{{ $kiriman->tracking_number }}</span>
                        @endif
                        &middot; dikirim {{ waktu_id($kiriman?->shipped_at) }}
                    </p>
                </div>

                <div class="pb-baris" style="gap:8px">
                    <span class="pb-lencana pb-lencana--{{ $kiriman?->warnaStatus() ?? 'abu' }}">
                        {{ $kiriman?->labelStatus() ?? 'Belum ada kiriman' }}
                    </span>

                    @if ($kiriman)
                        <a href="{{ route('panel.pengiriman.invoice', $kiriman) }}" target="_blank"
                           class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
                            <x-ikon nama="nota" /> Invoice
                        </a>

                        <form method="POST" action="{{ route('panel.pengiriman.diterima', $kiriman) }}">
                            @csrf
                            <button type="submit" class="pb-tombol pb-tombol--garis pb-tombol--kecil">
                                <x-ikon nama="cek" /> Tandai Diterima
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="pb-kartu">
            <p class="pb-samar" style="margin:0">Tidak ada paket di perjalanan.</p>
        </div>
    @endforelse
</div>

{{-- ====================================================================
     3. Tertahan karena pelunasan
     ====================================================================

     Tidak ada tombol aksi di sini, dan itu disengaja. Perpindahan ke Siap
     Dikirim terjadi sendiri saat Admin memverifikasi bukti pelunasan di
     halaman Pesanan Masuk — modul pengiriman tidak boleh punya jalan pintas
     yang melewati pemeriksaan nominal di sana.

     Daftar ini murni pemberitahuan: inilah paket yang tertahan, dan
     tertahannya karena uang, bukan karena produksi.
     ==================================================================== --}}
@if ($menungguLunas->isNotEmpty())
    <div class="pb-bagian">
        <h2>Menunggu Pelunasan</h2>

        <div class="pb-kabar pb-kabar--info">
            <p class="pb-kecil" style="margin:0">
                <x-ikon nama="info" />
                Produksinya sudah beres, tapi pesanan belum boleh dikirim sebelum
                lunas. Pesanan pindah ke Siap Dikirim sendiri begitu bukti
                pelunasannya diverifikasi di halaman <strong>Pesanan Masuk</strong>.
            </p>
        </div>

        <div class="pb-kartu">
            <table class="pb-tabel">
                <thead>
                    <tr>
                        <th>Pesanan</th>
                        <th>Pelanggan</th>
                        <th class="kanan">Total</th>
                        <th class="kanan">Sisa Tagihan</th>
                        <th class="kanan">Bukti masuk?</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($menungguLunas as $order)
                        @php
                            $menungguVerifikasi = $order->payments
                                ->where('type', App\Models\Payment::TYPE_PELUNASAN)
                                ->where('status', App\Models\Payment::STATUS_MENUNGGU)
                                ->isNotEmpty();
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('panel.pesanan.show', $order) }}" class="pb-angka">
                                    {{ $order->order_code }}
                                </a>
                            </td>
                            <td>{{ $order->user->name }}</td>
                            <td class="kanan">{{ rupiah($order->total) }}</td>
                            <td class="kanan">{{ rupiah($order->sisaTagihan()) }}</td>
                            <td class="kanan">
                                @if ($menungguVerifikasi)
                                    <span class="pb-lencana pb-lencana--peach">Perlu diverifikasi</span>
                                @else
                                    <span class="pb-kecil pb-samar">Belum ada bukti</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- ====================================================================
     4. Baru diterima — tujuh hari terakhir
     ==================================================================== --}}
@if ($baruDiterima->isNotEmpty())
    <div class="pb-bagian">
        <h2>Baru Diterima</h2>
        <p class="pb-kecil pb-samar">
            Tujuh hari terakhir saja. Pesanan di daftar ini masih bisa diajukan
            return oleh pelanggan.
        </p>

        <div class="pb-kartu">
            <table class="pb-tabel">
                <thead>
                    <tr>
                        <th>Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Kurir</th>
                        <th>Diterima</th>
                        <th class="kanan">Invoice</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($baruDiterima as $kiriman)
                        <tr>
                            <td class="pb-angka">{{ $kiriman->order->order_code }}</td>
                            <td>{{ $kiriman->order->user->name }}</td>
                            <td class="pb-kecil">
                                {{ $kiriman->courier }}
                                @if ($kiriman->tracking_number)
                                    <br><span class="pb-angka pb-samar">{{ $kiriman->tracking_number }}</span>
                                @endif
                            </td>
                            <td class="pb-kecil pb-angka">{{ waktu_id($kiriman->delivered_at) }}</td>
                            <td class="kanan">
                                <a href="{{ route('panel.pengiriman.invoice', $kiriman) }}" target="_blank"
                                   class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
                                    <x-ikon nama="nota" /> Lihat
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@endsection
