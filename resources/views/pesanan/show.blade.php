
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

{{-- ====================================================================
     TAHAP 14-16 — PRODUKSI, PENGIRIMAN, RETURN
     ====================================================================

     Ditaruh DI ATAS rincian harga, bukan di bawahnya. Alasannya: pelanggan
     yang membuka halaman ini setelah memesan ingin tahu "pesanan saya sampai
     mana", bukan membaca ulang rumus harganya. Rincian invoice tetap ada,
     cuma turun ke bawah.
     ==================================================================== --}}

        {{-- --------------------------------------------------------------
             Tindakan yang menunggu pelanggan — paling atas
             --------------------------------------------------------------
             Kalau ada yang harus dilakukan pelanggan, itulah hal pertama
             yang perlu dia lihat, bukan tersembunyi di bawah daftar barang.
        --}}
        @if ($bisaDiterima)
            <div class="pb-kabar pb-kabar--perhatian">
                <p style="margin:0 0 12px">
                    <x-ikon nama="kirim" />
                    <strong>Paket Anda sedang dalam perjalanan.</strong>
                    Sudah sampai? Tandai diterima supaya pesanan ini kami tutup.
                </p>

                <form method="POST" action="{{ route('pesanan.terima', $order) }}">
                    @csrf
                    <button type="submit" class="pb-tombol pb-tombol--utama">
                        <x-ikon nama="cek" /> Barang Sudah Saya Terima
                    </button>
                </form>

                <p class="pb-kecil pb-samar" style="margin:12px 0 0">
                    Periksa dulu isinya. Kalau ada yang tidak sesuai, Anda tetap bisa
                    mengajukan return setelah menandai diterima.
                </p>
            </div>
        @endif

        {{-- --------------------------------------------------------------
             PRODUKSI
             -------------------------------------------------------------- --}}
        <section class="pb-kartu pb-bagian">
            <div class="pb-baris pb-baris--rata" style="margin-bottom:16px">
                <h2 style="margin:0"><x-ikon nama="produksi" /> Produksi</h2>

                @if ($order->produksiSelesai())
                    <span class="pb-lencana pb-lencana--cyan">Selesai</span>
                @elseif ($order->tahapBerjalan())
                    <span class="pb-lencana pb-lencana--ungu">
                        Sedang: {{ $order->tahapBerjalan()->labelTahap() }}
                    </span>
                @endif
            </div>

            <x-tahap-produksi :tahap="$order->productionStages" />

            {{-- Keterangan tiap tahap, supaya pelanggan tahu arti kata
                 "pracetak" dan "finishing" tanpa harus bertanya. --}}
            @if ($order->productionStages->isNotEmpty())
                <table class="pb-tabel" style="margin-top:20px">
                    <thead>
                        <tr>
                            <th>Tahap</th>
                            <th>Keterangan</th>
                            <th class="kanan">Selesai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->productionStages as $t)
                            <tr>
                                <td>
                                    <span class="pb-lencana pb-lencana--{{ $t->warnaStatus() }}">
                                        {{ $t->labelTahap() }}
                                    </span>
                                </td>
                                <td class="pb-kecil pb-samar">
                                    {{ App\Models\ProductionStage::STAGE_KETERANGAN[$t->stage] }}
                                </td>
                                <td class="kanan pb-kecil pb-angka">
                                    {{ $t->finished_at ? waktu_id($t->finished_at) : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="pb-kecil pb-samar" style="margin:12px 0 0">
                    Tahap produksi dibuat setelah bukti pembayaran DP Anda diverifikasi.
                </p>
            @endif
        </section>

        {{-- --------------------------------------------------------------
             PENGIRIMAN
             -------------------------------------------------------------- --}}
        <section class="pb-kartu pb-bagian">
            <h2><x-ikon nama="kirim" /> Pengiriman</h2>

            @forelse ($order->shipments as $kiriman)
                <div class="pb-kartu pb-kartu--naik" style="margin-bottom:12px">
                    <div class="pb-baris pb-baris--rata" style="margin-bottom:12px">
                        <div>
                            <p style="margin:0; font-weight:600">{{ $kiriman->courier }}</p>
                            @if ($kiriman->tracking_number)
                                <p class="pb-kecil pb-angka pb-samar" style="margin:2px 0 0">
                                    Resi {{ $kiriman->tracking_number }}
                                </p>
                            @endif
                        </div>
                        <span class="pb-lencana pb-lencana--{{ $kiriman->warnaStatus() }}">
                            {{ $kiriman->labelStatus() }}
                        </span>
                    </div>

                    <table class="pb-tabel">
                        <tbody>
                            <tr>
                                <th style="width:40%">Dikirim</th>
                                <td class="pb-angka">{{ $kiriman->shipped_at ? waktu_id($kiriman->shipped_at) : 'belum' }}</td>
                            </tr>
                            <tr>
                                <th>Diterima</th>
                                <td class="pb-angka">{{ $kiriman->delivered_at ? waktu_id($kiriman->delivered_at) : 'belum' }}</td>
                            </tr>
                            @if ($kiriman->note)
                                <tr><th>Catatan</th><td class="pb-kecil">{{ $kiriman->note }}</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            @empty
                <p class="pb-samar" style="margin:0">
                    Belum ada data pengiriman. Paket dikemas setelah produksi selesai dan
                    pembayaran lunas.
                </p>
            @endforelse

            {{-- Penjelasan kalau ada lebih dari satu kiriman. Tanpa ini,
                 pelanggan yang melihat dua resi akan bingung. --}}
            @if ($order->shipments->count() > 1)
                <p class="pb-kecil pb-samar" style="margin:12px 0 0">
                    <x-ikon nama="info" />
                    Pesanan ini dikirim lebih dari sekali karena ada penggantian barang.
                    Riwayat resi yang lama tetap bisa Anda lihat di atas.
                </p>
            @endif
        </section>

        {{-- --------------------------------------------------------------
             RETURN
             -------------------------------------------------------------- --}}
        <section class="pb-kartu pb-bagian">
            <div class="pb-baris pb-baris--rata" style="margin-bottom:16px">
                <h2 style="margin:0"><x-ikon nama="balik" /> Return</h2>

                @if ($bisaAjukanRetur)
                    <a href="{{ route('pesanan.retur.buat', $order) }}"
                       class="pb-tombol pb-tombol--garis pb-tombol--kecil">
                        <x-ikon nama="tambah" /> Ajukan Return
                    </a>
                @endif
            </div>

            @forelse ($order->returns as $retur)
                <div class="pb-kartu pb-kartu--naik" style="margin-bottom:12px">
                    <div class="pb-baris pb-baris--rata" style="margin-bottom:12px">
                        <div>
                            <p style="margin:0; font-weight:600">{{ $retur->labelAlasan() }}</p>
                            <p class="pb-kecil pb-samar" style="margin:2px 0 0">
                                Diajukan {{ waktu_id($retur->created_at) }}
                            </p>
                        </div>
                        <span class="pb-lencana pb-lencana--{{ $retur->warnaStatus() }}">
                            {{ $retur->labelStatus() }}
                        </span>
                    </div>

                    <p class="pb-kecil" style="margin:0 0 12px">{{ $retur->description }}</p>

                    @if ($retur->photo_path)
                        <a href="{{ asset('storage/' . $retur->photo_path) }}" target="_blank">
                            <img src="{{ asset('storage/' . $retur->photo_path) }}"
                                 alt="Foto bukti return"
                                 style="max-width:220px; border-radius:var(--pb-r); border:1px solid var(--pb-garis)">
                        </a>
                    @endif

                    {{-- Hasil peninjauan. Hanya muncul setelah admin
                         memutuskan, supaya pengajuan yang masih ditinjau
                         tidak terlihat seperti sudah ditolak. --}}
                    @if (! $retur->isDiajukan())
                        <div class="pb-kartu__kaki">
                            @if ($retur->labelKeputusan())
                                <p class="pb-kecil" style="margin:0 0 4px">
                                    <strong>Keputusan:</strong> {{ $retur->labelKeputusan() }}
                                    @if ($retur->refund_amount)
                                        &middot; <span class="pb-angka">{{ rupiah($retur->refund_amount) }}</span>
                                    @endif
                                </p>
                            @endif

                            @if ($retur->admin_note)
                                <p class="pb-kecil" style="margin:0">
                                    <strong>Catatan dari kami:</strong> {{ $retur->admin_note }}
                                </p>
                            @endif

                            @if ($retur->isCetakUlang() && $retur->status !== App\Models\OrderReturn::STATUS_SELESAI)
                                <p class="pb-kecil pb-samar" style="margin:8px 0 0">
                                    Pesanan Anda sedang kami cetak ulang. Kemajuannya bisa dilihat
                                    di bagian Produksi di atas. Tidak ada biaya tambahan.
                                </p>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                @if ($bisaAjukanRetur)
                    <p class="pb-samar" style="margin:0">
                        Ada yang tidak sesuai dengan pesanan Anda? Ajukan return dan kami
                        tinjau.
                    </p>
                @elseif ($returBerjalan)
                    <p class="pb-samar" style="margin:0">
                        Pengajuan return Anda sedang kami tangani.
                    </p>
                @else
                    <p class="pb-samar" style="margin:0">
                        Return bisa diajukan setelah pesanan berstatus Selesai, yaitu setelah
                        barang Anda terima.
                    </p>
                @endif
            @endforelse
        </section>

        {{-- --------------------------------------------------------------
             RIWAYAT PESANAN
             --------------------------------------------------------------
             Dibaca dari order_status_logs, bukan ditebak dari kolom status.
             Itulah gunanya tabel log — kolom status cuma tahu keadaan
             sekarang, log tahu seluruh perjalanannya.
        --}}
        <section class="pb-kartu pb-bagian">
            <h2><x-ikon nama="lacak" /> Riwayat Pesanan</h2>

            <ul class="pb-alur">
                @foreach ($order->statusLogs as $log)
                    <li class="{{ $loop->last ? 'kini' : 'lewat' }}">
                        <p class="pb-alur__judul">{{ $log->labelStatus() }}</p>
                        <p class="pb-alur__waktu">{{ waktu_id($log->created_at) }}</p>
                        @if ($log->note)
                            <p class="pb-kecil pb-timpa" style="margin:4px 0 0">{{ $log->note }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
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
