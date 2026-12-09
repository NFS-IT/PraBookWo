@extends('layouts.app')

@section('judul', 'Papan Kerja Produksi')

@section('isi')

{{--
    PAPAN KERJA PRODUKSI — Tahap 14
    ==========================================================================

    Halaman ini menjawab satu pertanyaan operator saat membuka laptop pagi
    hari: "apa yang harus saya kerjakan sekarang".

    Karena itu urutan bagiannya bukan abjad dan bukan waktu, tapi urgensi:

      1. Tahap yang sedang berjalan  -> mesin mana yang sedang jalan
      2. Pesanan dalam pengerjaan    -> pekerjaan utama
      3. Baru selesai                -> konfirmasi bahwa kerjanya diterima
      4. Rata-rata durasi            -> rekap, paling bawah

    Rekap ditaruh paling bawah dengan sengaja. Angka rata-rata berguna untuk
    rapat, bukan untuk mengerjakan cetakan — menaruhnya di atas berarti
    operator harus menggulir melewatinya setiap kali membuka halaman.
--}}

<div class="pb-baris pb-baris--rata">
    <div>
        <h1 style="margin-bottom:4px">Papan Kerja Produksi</h1>
        <p class="pb-timpa" style="margin:0">
            Empat tahap per pesanan: pracetak, cetak, finishing, quality control.
            Pesanan pindah sendiri ke tahap berikutnya begitu keempatnya selesai.
        </p>
    </div>
    <span class="pb-lencana pb-lencana--ungu">
        <x-ikon nama="produksi" /> {{ auth()->user()->labelPeran() }}
    </span>
</div>

{{-- ====================================================================
     Rekap angka
     ==================================================================== --}}
<div class="pb-kisi" style="margin-top:32px">
    <div class="pb-kartu pb-kartu--aksen">
        <p class="pb-label">Antrian produksi</p>
        <p class="pb-harga pb-harga--besar pb-harga--netral" data-polos data-angka="{{ $jumlahAntrian }}">0</p>
        <p class="pb-kecil pb-samar" style="margin:0">DP lunas, belum disentuh operator</p>
    </div>

    <div class="pb-kartu pb-kartu--aksen" style="--aksen: var(--pb-ungu)">
        <p class="pb-label">Sedang diproduksi</p>
        <p class="pb-harga pb-harga--besar pb-harga--netral" data-polos data-angka="{{ $jumlahProduksi }}">0</p>
        <p class="pb-kecil pb-samar" style="margin:0">Minimal satu tahap sudah dimulai</p>
    </div>

    <div class="pb-kartu pb-kartu--aksen" style="--aksen: var(--pb-cyan)">
        <p class="pb-label">Tahap berjalan sekarang</p>
        <p class="pb-harga pb-harga--besar pb-harga--netral" data-polos data-angka="{{ $sedangBerjalan->count() }}">0</p>
        <p class="pb-kecil pb-samar" style="margin:0">Di seluruh percetakan, semua operator</p>
    </div>
</div>

{{-- ====================================================================
     1. Tahap yang sedang berjalan
     ==================================================================== --}}
@if ($sedangBerjalan->isNotEmpty())
    <div class="pb-bagian">
        <h2>Sedang Dikerjakan</h2>

        <div class="pb-kartu">
            <table class="pb-tabel">
                <thead>
                    <tr>
                        <th>Pesanan</th>
                        <th>Tahap</th>
                        <th>Operator</th>
                        <th>Mulai</th>
                        <th class="kanan">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sedangBerjalan as $t)
                        <tr>
                            <td>
                                <a href="{{ route('panel.produksi.show', $t->order) }}" class="pb-angka">
                                    {{ $t->order->order_code }}
                                </a>
                                <p class="pb-kecil pb-samar" style="margin:2px 0 0">
                                    {{ $t->order->user->name }}
                                </p>
                            </td>
                            <td><span class="pb-lencana pb-lencana--ungu">{{ $t->labelTahap() }}</span></td>
                            <td>{{ $t->operator?->name ?? '—' }}</td>
                            <td class="pb-kecil pb-angka">{{ waktu_id($t->started_at) }}</td>
                            <td class="kanan">
                                <a href="{{ route('panel.produksi.show', $t->order) }}"
                                   class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
                                    Buka
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- ====================================================================
     2. Pesanan dalam pengerjaan
     ==================================================================== --}}
<div class="pb-bagian">
    <h2>Pesanan di Produksi</h2>

    @forelse ($dikerjakan as $order)
        <div class="pb-kartu" style="margin-bottom:16px">

            <div class="pb-baris pb-baris--rata" style="margin-bottom:16px">
                <div>
                    <p class="pb-angka" style="margin:0 0 2px; font-size:1.0625rem">
                        <a href="{{ route('panel.produksi.show', $order) }}">{{ $order->order_code }}</a>
                    </p>
                    <p class="pb-kecil pb-samar" style="margin:0">
                        {{ $order->user->name }} &middot;
                        {{ $order->items->count() }} item &middot;
                        masuk {{ waktu_id($order->submitted_at) }}
                    </p>
                </div>

                <div class="pb-baris" style="gap:8px">
                    <span class="pb-lencana pb-lencana--{{ $order->warnaStatus() }}">
                        {{ $order->labelStatus() }}
                    </span>
                    <a href="{{ route('panel.produksi.show', $order) }}"
                       class="pb-tombol pb-tombol--utama pb-tombol--kecil">
                        <x-ikon nama="produksi" /> Kerjakan
                    </a>
                </div>
            </div>

            {{-- Pita empat tahap. Datanya sudah di-eager load controller. --}}
            <x-tahap-produksi :tahap="$order->productionStages" />

            {{-- Ringkasan barang yang dicetak, supaya operator tahu isinya
                 tanpa membuka halaman detail. --}}
            <div class="pb-kartu__kaki">
                <p class="pb-label" style="margin-bottom:6px">Barang</p>
                @foreach ($order->items as $item)
                    <p class="pb-kecil" style="margin:0 0 2px">
                        {{ $item->category_name }} &mdash;
                        <span class="pb-angka">{{ $item->ringkasanSpesifikasi() }}</span>
                    </p>
                @endforeach
            </div>
        </div>
    @empty
        <div class="pb-kartu">
            <p class="pb-samar" style="margin:0">
                Tidak ada pesanan di produksi saat ini.
            </p>
            <p class="pb-kecil pb-samar" style="margin:8px 0 0">
                Pesanan masuk ke sini sendiri begitu Admin memverifikasi bukti
                pembayaran DP di halaman Pesanan Masuk.
            </p>
        </div>
    @endforelse
</div>

{{-- ====================================================================
     3. Baru selesai diproduksi
     ====================================================================

     Ditampilkan supaya operator melihat pekerjaannya sudah diterima dan
     tidak perlu menanyakannya ke admin. Tidak ada tombol — sisanya bukan
     urusan produksi lagi.
     ==================================================================== --}}
@if ($baruSelesai->isNotEmpty())
    <div class="pb-bagian">
        <h2>Produksi Beres, Menunggu Tahap Lain</h2>

        <div class="pb-kartu">
            <table class="pb-tabel">
                <thead>
                    <tr>
                        <th>Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Status sekarang</th>
                        <th>Yang ditunggu</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($baruSelesai as $order)
                        <tr>
                            <td class="pb-angka">{{ $order->order_code }}</td>
                            <td>{{ $order->user->name }}</td>
                            <td>
                                <span class="pb-lencana pb-lencana--{{ $order->warnaStatus() }}">
                                    {{ $order->labelStatus() }}
                                </span>
                            </td>
                            <td class="pb-kecil pb-samar">
                                @if ($order->status === App\Models\Order::STATUS_MENUNGGU_PELUNASAN)
                                    Pelunasan dari pelanggan
                                @else
                                    Dikemas bagian pengiriman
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
     4. Rata-rata durasi tiap tahap
     ====================================================================

     Inilah angka yang menjadi alasan production_stages dibuat sebagai tabel
     tersendiri dan bukan satu kolom status di orders. Dengan satu kolom,
     pertanyaan "finishing rata-rata butuh berapa lama" tidak bisa dijawab
     query apa pun.
     ==================================================================== --}}
<div class="pb-bagian">
    <h2>Rata-rata Lama Pengerjaan</h2>

    <div class="pb-kartu">
        <table class="pb-tabel">
            <thead>
                <tr>
                    <th>Tahap</th>
                    <th>Keterangan</th>
                    <th class="kanan">Rata-rata</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rataDurasi as $stage => $jam)
                    <tr>
                        <td>{{ App\Models\ProductionStage::STAGE_LABEL[$stage] }}</td>
                        <td class="pb-kecil pb-samar">
                            {{ App\Models\ProductionStage::STAGE_KETERANGAN[$stage] }}
                        </td>
                        <td class="kanan">
                            @if ($jam === null)
                                <span class="pb-samar pb-kecil">belum ada data</span>
                            @else
                                <span class="pb-angka">{{ angka($jam, 1) }} jam</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="pb-kecil pb-samar" style="margin:16px 0 0">
            Dihitung dari selisih waktu mulai dan waktu selesai setiap tahap yang
            sudah ditandai selesai. Tahap yang belum pernah diselesaikan tidak
            punya angka.
        </p>
    </div>
</div>

@endsection
