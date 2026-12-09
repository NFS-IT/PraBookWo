@extends('layouts.app')

@section('judul', 'Tinjau Return ' . $order->order_code)

@section('isi')

{{--
    PENINJAUAN SATU PENGAJUAN RETURN — Tahap 16
    ==========================================================================

    Halaman keputusan. Dua kolom:

      kolom lebar   pengajuan pelanggan + formulir keputusan
      kolom sempit  konteks pesanan: barang, produksi, pengiriman, pembayaran

    Kolom sempit itu bukan hiasan. Keputusan "cetak ulang atau refund"
    bergantung pada hal-hal di sana: kalau cacatnya di finishing, cetak ulang
    masih mungkin; kalau barangnya sudah dipakai acara yang lewat, refund yang
    masuk akal. Admin tidak perlu membuka tiga halaman lain untuk tahu itu.
--}}

<div class="pb-baris pb-baris--rata">
    <div>
        <p class="pb-label" style="margin-bottom:4px">Pengajuan return</p>
        <h1 class="pb-angka" style="margin-bottom:4px">{{ $order->order_code }}</h1>
        <p class="pb-timpa" style="margin:0">
            {{ $retur->user->name }} &middot; diajukan {{ waktu_id($retur->created_at) }}
        </p>
    </div>

    <div class="pb-baris" style="gap:8px">
        <span class="pb-lencana pb-lencana--{{ $retur->warnaStatus() }}">
            {{ $retur->labelStatus() }}
        </span>
        <a href="{{ route('panel.retur.index') }}" class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
            Kembali
        </a>
    </div>
</div>

<div class="pb-kisi-2" style="margin-top:32px">

    {{-- ================================================================
         KOLOM LEBAR
         ================================================================ --}}
    <div>
        {{-- Isi pengajuan ------------------------------------------- --}}
        <div class="pb-kartu">
            <h3>Keluhan Pelanggan</h3>

            <table class="pb-tabel">
                <tbody>
                    <tr>
                        <th style="width:32%">Alasan</th>
                        <td><strong>{{ $retur->labelAlasan() }}</strong></td>
                    </tr>
                    <tr>
                        <th>Penjelasan</th>
                        <td>{{ $retur->description }}</td>
                    </tr>
                    @if ($retur->photo_path)
                        <tr>
                            <th>Foto bukti</th>
                            <td>
                                {{--
                                    Gambar dibungkus tautan ke berkas aslinya.
                                    Tampil kecil di halaman supaya tata letak
                                    tidak rusak oleh foto ponsel 4000 piksel,
                                    tapi admin tetap bisa membukanya ukuran
                                    penuh untuk memeriksa cacat yang halus.
                                --}}
                                <a href="{{ asset('storage/' . $retur->photo_path) }}" target="_blank">
                                    <img src="{{ asset('storage/' . $retur->photo_path) }}"
                                         alt="Foto bukti return"
                                         style="max-width:320px; border-radius:var(--pb-r); border:1px solid var(--pb-garis)">
                                </a>
                                <p class="pb-kecil pb-samar" style="margin:6px 0 0">
                                    Klik untuk membuka ukuran penuh.
                                </p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- Formulir keputusan, atau hasilnya kalau sudah diputuskan --}}
        @if ($retur->isDiajukan())

            <div class="pb-kartu" style="margin-top:24px">
                <h3>Keputusan</h3>

                <form method="POST" action="{{ route('panel.retur.putuskan', $retur) }}">
                    @csrf

                    {{--
                        Tiga kolom yang saling bergantung:

                            keputusan     setujui | tolak
                            resolution    cetak_ulang | refund   (kalau setujui)
                            refund_amount nominal                (kalau refund)

                        Kebergantungan itu ditegakkan DUA KALI, dan keduanya
                        perlu:

                          - JavaScript di bawah menyembunyikan kolom yang tidak
                            relevan. Ini kenyamanan; kalau JS mati, semua kolom
                            terlihat dan formulirnya tetap bisa diisi.

                          - required_if di PutusanReturnRequest yang benar-benar
                            menolak. Ini penjagaan; tidak bisa dilewati dengan
                            mematikan JavaScript.

                        Menyembunyikan kolom tanpa validasi server adalah
                        kesalahan yang paling sering terjadi pada formulir
                        bersyarat.
                    --}}

                    <div class="pb-bidang">
                        <label>Setujui atau tolak</label>

                        <label class="pb-kartu pb-kartu--rapat"
                               style="display:block; cursor:pointer; margin-bottom:8px">
                            <input type="radio" name="keputusan" value="setujui"
                                   data-keputusan
                                   {{ old('keputusan') === 'setujui' ? 'checked' : '' }}>
                            <strong>Setujui pengajuan</strong>
                            <p class="pb-kecil pb-samar" style="margin:4px 0 0 22px">
                                Keluhannya terbukti. Pilih bentuk penyelesaiannya di bawah.
                            </p>
                        </label>

                        <label class="pb-kartu pb-kartu--rapat"
                               style="display:block; cursor:pointer; margin:0">
                            <input type="radio" name="keputusan" value="tolak"
                                   data-keputusan
                                   {{ old('keputusan') === 'tolak' ? 'checked' : '' }}>
                            <strong>Tolak pengajuan</strong>
                            <p class="pb-kecil pb-samar" style="margin:4px 0 0 22px">
                                Status pesanan tidak berubah. Alasan penolakan wajib ditulis
                                di catatan, karena pelanggan membacanya.
                            </p>
                        </label>

                        @error('keputusan') <p class="pb-salah">{{ $message }}</p> @enderror
                    </div>

                    {{-- Bentuk penyelesaian — hanya relevan kalau disetujui --}}
                    <div class="pb-bidang" data-blok="resolution">
                        <label>Bentuk penyelesaian</label>

                        <label class="pb-kartu pb-kartu--rapat"
                               style="display:block; cursor:pointer; margin-bottom:8px">
                            <input type="radio" name="resolution"
                                   value="{{ App\Models\OrderReturn::RESOLUTION_CETAK_ULANG }}"
                                   data-resolution
                                   {{ old('resolution') === App\Models\OrderReturn::RESOLUTION_CETAK_ULANG ? 'checked' : '' }}>
                            <strong>Cetak Ulang</strong>
                            <p class="pb-kecil pb-samar" style="margin:4px 0 0 22px">
                                Status pesanan kembali ke <strong>Sedang Diproduksi</strong>, dan
                                empat tahap kerjanya dibuat ulang dari awal. Pelanggan
                                <strong>tidak</strong> ditagih lagi — begitu produksi kelar,
                                pesanan langsung siap dikirim karena sudah lunas.
                            </p>
                        </label>

                        <label class="pb-kartu pb-kartu--rapat"
                               style="display:block; cursor:pointer; margin:0">
                            <input type="radio" name="resolution"
                                   value="{{ App\Models\OrderReturn::RESOLUTION_REFUND }}"
                                   data-resolution
                                   {{ old('resolution') === App\Models\OrderReturn::RESOLUTION_REFUND ? 'checked' : '' }}>
                            <strong>Pengembalian Dana</strong>
                            <p class="pb-kecil pb-samar" style="margin:4px 0 0 22px">
                                Status pesanan tetap <strong>Selesai</strong>. Yang dicatat sistem
                                adalah keputusannya; transfer uangnya dilakukan di luar sistem,
                                lalu return ditandai selesai.
                            </p>
                        </label>

                        @error('resolution') <p class="pb-salah">{{ $message }}</p> @enderror
                    </div>

                    {{-- Nominal — hanya relevan kalau refund --}}
                    <div class="pb-bidang" data-blok="refund">
                        <label for="refund_amount">Nominal pengembalian</label>
                        <input type="number" id="refund_amount" name="refund_amount"
                               class="pb-input @error('refund_amount') salah @enderror"
                               min="1" step="1"
                               max="{{ (int) $order->total }}"
                               value="{{ old('refund_amount') }}"
                               placeholder="0">
                        <p class="pb-bidang__bantuan">
                            Maksimal {{ rupiah($order->total) }}, yaitu total pesanan ini.
                            Boleh lebih kecil kalau yang cacat hanya sebagian.
                        </p>
                        @error('refund_amount') <p class="pb-salah">{{ $message }}</p> @enderror
                    </div>

                    <div class="pb-bidang">
                        <label for="admin_note">Catatan untuk pelanggan</label>
                        <textarea id="admin_note" name="admin_note"
                                  class="pb-area @error('admin_note') salah @enderror"
                                  placeholder="Contoh: hasil pemeriksaan menunjukkan 12 eksemplar bermasalah pada jilidan. Kami cetak ulang seluruh batch.">{{ old('admin_note') }}</textarea>
                        <p class="pb-bidang__bantuan">
                            Dibaca pelanggan di halaman pesanannya. <strong>Wajib diisi</strong>
                            kalau pengajuan ditolak.
                        </p>
                        @error('admin_note') <p class="pb-salah">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="pb-tombol pb-tombol--utama pb-tombol--lebar">
                        <x-ikon nama="cek" /> Simpan Keputusan
                    </button>
                </form>
            </div>

        @else

            {{-- Sudah diputuskan. Yang ditampilkan hasilnya, bukan formulir. --}}
            <div class="pb-kartu" style="margin-top:24px">
                <h3>Hasil Peninjauan</h3>

                <table class="pb-tabel">
                    <tbody>
                        <tr>
                            <th style="width:32%">Status</th>
                            <td>
                                <span class="pb-lencana pb-lencana--{{ $retur->warnaStatus() }}">
                                    {{ $retur->labelStatus() }}
                                </span>
                            </td>
                        </tr>
                        @if ($retur->labelKeputusan())
                            <tr><th>Keputusan</th><td><strong>{{ $retur->labelKeputusan() }}</strong></td></tr>
                        @endif
                        @if ($retur->refund_amount)
                            <tr><th>Nominal pengembalian</th><td class="pb-angka">{{ rupiah($retur->refund_amount) }}</td></tr>
                        @endif
                        @if ($retur->admin_note)
                            <tr><th>Catatan admin</th><td>{{ $retur->admin_note }}</td></tr>
                        @endif
                        <tr>
                            <th>Ditangani</th>
                            <td>
                                {{ waktu_id($retur->handled_at) }}
                                @if ($retur->handledBy)
                                    &middot; {{ $retur->handledBy->name }}
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>

                @if ($retur->status === App\Models\OrderReturn::STATUS_DISETUJUI)
                    <div class="pb-kartu__kaki">
                        <form method="POST" action="{{ route('panel.retur.selesai', $retur) }}">
                            @csrf
                            <button type="submit" class="pb-tombol pb-tombol--garis pb-tombol--kecil">
                                <x-ikon nama="cek" /> Tandai Penanganan Selesai
                            </button>
                        </form>
                        <p class="pb-kecil pb-samar" style="margin:12px 0 0">
                            Tekan setelah uangnya ditransfer, atau setelah kiriman
                            penggantinya diterima pelanggan.
                        </p>
                    </div>
                @endif
            </div>

        @endif
    </div>

    {{-- ================================================================
         KOLOM SEMPIT — konteks pesanan
         ================================================================ --}}
    <div>
        <div class="pb-kartu pb-kartu--rapat">
            <p class="pb-label">Pesanan</p>
            <table class="pb-tabel">
                <tbody>
                    <tr><th>Status</th>
                        <td><span class="pb-lencana pb-lencana--{{ $order->warnaStatus() }}">{{ $order->labelStatus() }}</span></td></tr>
                    <tr><th>Total</th><td class="pb-angka">{{ rupiah($order->total) }}</td></tr>
                    <tr><th>Sudah dibayar</th><td class="pb-angka">{{ rupiah($order->totalDibayar()) }}</td></tr>
                    <tr><th>Selesai pada</th><td class="pb-kecil pb-angka">{{ waktu_id($order->completed_at) }}</td></tr>
                </tbody>
            </table>
            <a href="{{ route('panel.pesanan.show', $order) }}"
               class="pb-tombol pb-tombol--kedua pb-tombol--kecil pb-tombol--lebar" style="margin-top:12px">
                <x-ikon nama="nota" /> Buka detail pesanan
            </a>
        </div>

        <div class="pb-kartu pb-kartu--rapat" style="margin-top:16px">
            <p class="pb-label">Barang</p>
            @foreach ($order->items as $item)
                <div style="padding:8px 0; border-bottom:1px solid var(--pb-garis)">
                    <p style="margin:0; font-size:.9375rem; font-weight:600">{{ $item->category_name }}</p>
                    <p class="pb-kecil pb-angka pb-samar" style="margin:0">{{ $item->ringkasanSpesifikasi() }}</p>
                </div>
            @endforeach
        </div>

        <div class="pb-kartu pb-kartu--rapat" style="margin-top:16px">
            <p class="pb-label">Produksi</p>
            <x-tahap-produksi :tahap="$order->productionStages" />
        </div>

        <div class="pb-kartu pb-kartu--rapat" style="margin-top:16px">
            <p class="pb-label">Pengiriman</p>
            @forelse ($order->shipments as $kiriman)
                <p class="pb-kecil" style="margin:0 0 8px">
                    <span class="pb-lencana pb-lencana--{{ $kiriman->warnaStatus() }}">
                        {{ $kiriman->labelStatus() }}
                    </span><br>
                    {{ $kiriman->courier }}
                    @if ($kiriman->tracking_number)
                        &middot; <span class="pb-angka">{{ $kiriman->tracking_number }}</span>
                    @endif
                    <br>
                    <span class="pb-samar">diterima {{ waktu_id($kiriman->delivered_at) }}</span>
                </p>
            @empty
                <p class="pb-kecil pb-samar" style="margin:0">Belum ada data pengiriman.</p>
            @endforelse
        </div>
    </div>
</div>

@endsection

{{--
    Menyembunyikan kolom yang tidak relevan.

    Ditulis vanilla JavaScript tanpa kerangka apa pun, dan ditaruh di
    @push('skrip') supaya hanya ikut di halaman ini — bukan di seluruh
    aplikasi lewat praroroball.js.

    SEKALI LAGI: ini kenyamanan, bukan penjagaan. Kalau JavaScript dimatikan,
    semua kolom terlihat dan formulirnya tetap berfungsi penuh. Yang menolak
    kombinasi yang salah adalah required_if di PutusanReturnRequest.
--}}
@push('skrip')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var blokResolution = document.querySelector('[data-blok="resolution"]');
    var blokRefund     = document.querySelector('[data-blok="refund"]');

    if (!blokResolution || !blokRefund) return;

    function segarkan() {
        var keputusan = document.querySelector('[data-keputusan]:checked');
        var setujui   = keputusan && keputusan.value === 'setujui';

        blokResolution.hidden = !setujui;

        var resolution = document.querySelector('[data-resolution]:checked');
        var refund     = setujui && resolution && resolution.value === 'refund';

        blokRefund.hidden = !refund;
    }

    document.querySelectorAll('[data-keputusan], [data-resolution]').forEach(function (el) {
        el.addEventListener('change', segarkan);
    });

    segarkan();
});
</script>
@endpush
