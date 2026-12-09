@extends('layouts.app')

@section('judul', 'Kemas Pesanan ' . $order->order_code)

@section('isi')

{{--
    FORMULIR PENGEMASAN — Tahap 15
    ==========================================================================

    Formulir ini membuat satu baris di tabel shipments berstatus 'disiapkan'.
    Status PESANAN belum berubah — masih 'siap_kirim'. Pesanan baru pindah ke
    'dikirim' nanti, saat nomor resi diisi di halaman daftar.

    Dua langkah, bukan satu, karena di antara keduanya ada jeda nyata: surat
    jalan dicetak pagi, kurir datang sore.
--}}

<div class="pb-baris pb-baris--rata">
    <div>
        <p class="pb-label" style="margin-bottom:4px">Pengiriman untuk</p>
        <h1 class="pb-angka" style="margin-bottom:4px">{{ $order->order_code }}</h1>
        <p class="pb-timpa" style="margin:0">{{ $order->user->name }}</p>
    </div>
    <a href="{{ route('panel.pengiriman.index') }}" class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
        Kembali
    </a>
</div>

<div class="pb-kisi-2" style="margin-top:32px">

    {{-- ================================================================
         Formulir
         ================================================================ --}}
    <div class="pb-kartu">
        <h3>Data Pengiriman</h3>

        <form method="POST" action="{{ route('panel.pengiriman.simpan', $order) }}">
            @csrf

            <div class="pb-bidang">
                <label for="courier">Kurir</label>

                {{--
                    Daftar pilihan + isian bebas.

                    <datalist> memberi saran tanpa membatasi. Admin bisa memilih
                    "JNE" dari daftar atau mengetik "Travel Rahayu" yang tidak
                    ada di daftar — keduanya tersimpan.

                    Kalau dipakai <select>, kurir di luar daftar tidak bisa
                    dimasukkan sama sekali, dan admin terpaksa memilih yang
                    paling mirip. Data jadi bohong demi formulir yang rapi.

                    Daftarnya datang dari Shipment::KURIR_UMUM, bukan ditulis di
                    sini — satu tempat kalau nanti ditambah.
                --}}
                <input type="text" id="courier" name="courier"
                       class="pb-input @error('courier') salah @enderror"
                       list="daftar-kurir" required
                       value="{{ old('courier') }}"
                       placeholder="Pilih dari daftar atau ketik sendiri">

                <datalist id="daftar-kurir">
                    @foreach ($kurir as $nama)
                        <option value="{{ $nama }}"></option>
                    @endforeach
                </datalist>

                <p class="pb-bidang__bantuan">
                    Pilih <strong>Ambil Sendiri</strong> kalau pelanggan datang ke tempat —
                    nomor resi tidak akan diminta untuk pilihan itu.
                </p>
                @error('courier') <p class="pb-salah">{{ $message }}</p> @enderror
            </div>

            <div class="pb-bidang">
                <label for="tracking_number">
                    Nomor resi <span class="pb-samar">(boleh nanti)</span>
                </label>
                <input type="text" id="tracking_number" name="tracking_number" class="pb-input"
                       value="{{ old('tracking_number') }}"
                       placeholder="Kosongkan kalau kurir belum datang">
                <p class="pb-bidang__bantuan">
                    Biasanya dikosongkan dulu. Resi diisi di halaman daftar pengiriman
                    sesudah paket diserahkan ke kurir.
                </p>
            </div>

            <div class="pb-bidang">
                <label for="note">Catatan pengiriman <span class="pb-samar">(opsional)</span></label>
                <textarea id="note" name="note" class="pb-area"
                          placeholder="Contoh: 2 dus, total 18 kg. Titip ke satpam kalau penerima tidak ada.">{{ old('note') }}</textarea>
                <p class="pb-bidang__bantuan">Ikut tercetak di surat jalan.</p>
            </div>

            <button type="submit" class="pb-tombol pb-tombol--utama pb-tombol--lebar">
                <x-ikon nama="kirim" /> Simpan &amp; Buka Surat Jalan
            </button>
        </form>
    </div>

    {{-- ================================================================
         Ringkasan yang akan tercetak di surat jalan
         ================================================================ --}}
    <div>
        <div class="pb-kartu pb-kartu--rapat">
            <p class="pb-label">Penerima</p>
            <p style="margin:0 0 2px; font-weight:600">
                {{ $order->recipient_name ?? $order->user->name }}
            </p>
            <p class="pb-kecil pb-angka pb-samar" style="margin:0 0 8px">
                {{ $order->recipient_phone ?? $order->user->phone ?? '—' }}
            </p>
            <p class="pb-kecil" style="margin:0">
                {{ $order->shipping_address ?? $order->user->address ?? 'Alamat belum diisi.' }}
            </p>
        </div>

        <div class="pb-kartu pb-kartu--rapat" style="margin-top:16px">
            <p class="pb-label">Isi paket</p>
            @foreach ($order->items as $item)
                <div style="padding:8px 0; border-bottom:1px solid var(--pb-garis)">
                    <p style="margin:0; font-size:.9375rem; font-weight:600">{{ $item->category_name }}</p>
                    <p class="pb-kecil pb-angka pb-samar" style="margin:0">
                        {{ $item->ringkasanSpesifikasi() }}
                    </p>
                </div>
            @endforeach

            <div class="pb-baris pb-baris--rata" style="margin-top:12px">
                <span class="pb-label">Total pesanan</span>
                <span class="pb-angka">{{ rupiah($order->total) }}</span>
            </div>
            <div class="pb-baris pb-baris--rata">
                <span class="pb-label">Sisa tagihan</span>
                <span class="pb-angka">{{ rupiah($order->sisaTagihan()) }}</span>
            </div>
        </div>

        {{-- Riwayat kiriman sebelumnya. Hanya muncul kalau ada, yaitu pada
             pesanan yang pernah dicetak ulang akibat return. --}}
        @if ($order->shipments->isNotEmpty())
            <div class="pb-kartu pb-kartu--rapat" style="margin-top:16px">
                <p class="pb-label">Kiriman sebelumnya</p>
                @foreach ($order->shipments as $lama)
                    <p class="pb-kecil" style="margin:0 0 6px">
                        <span class="pb-lencana pb-lencana--{{ $lama->warnaStatus() }}">
                            {{ $lama->labelStatus() }}
                        </span>
                        {{ $lama->courier }}
                        @if ($lama->tracking_number)
                            &middot; <span class="pb-angka">{{ $lama->tracking_number }}</span>
                        @endif
                    </p>
                @endforeach
                <p class="pb-kecil pb-samar" style="margin:8px 0 0">
                    Pesanan ini dikirim lebih dari sekali. Resi lama tidak ditimpa —
                    itulah sebabnya pengiriman jadi tabel tersendiri, bukan kolom di
                    tabel pesanan.
                </p>
            </div>
        @endif
    </div>
</div>

@endsection
