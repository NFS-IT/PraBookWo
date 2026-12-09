@extends('layouts.app')

@section('judul', 'Ajukan Return ' . $order->order_code)

@section('isi')

{{--
    FORMULIR PENGAJUAN RETURN — Tahap 16, sisi pelanggan
    ==========================================================================

    Formulir ini membuat satu baris di order_returns berstatus 'diajukan'.
    Status PESANAN tidak berubah — tetap 'selesai' sampai admin memutuskan.

    Kenapa begitu: pengajuan yang nanti ditolak tidak boleh meninggalkan jejak
    pada status pesanan. Kalau status ikut berubah sekarang, pesanan yang
    pengajuannya ditolak harus dikembalikan lagi — dua perpindahan untuk
    sesuatu yang seharusnya tidak pernah terjadi.

    Catatan penting soal enctype pada <form> di bawah: tanpa
    multipart/form-data, berkas foto TIDAK terkirim sama sekali. Yang sampai di
    server cuma namanya, dan $request->hasFile() mengembalikan false tanpa satu
    pun pesan error. Ini salah satu bug formulir yang paling membingungkan
    karena semuanya terlihat normal.
--}}

<div class="pb-baris pb-baris--rata">
    <div>
        <p class="pb-label" style="margin-bottom:4px">Ajukan return untuk</p>
        <h1 class="pb-angka" style="margin-bottom:4px">{{ $order->order_code }}</h1>
        <p class="pb-timpa" style="margin:0">
            Diterima {{ waktu_id($order->completed_at) }}
        </p>
    </div>
    <a href="{{ route('pesanan.show', $order) }}" class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
        Batal
    </a>
</div>

<div class="pb-kisi-2" style="margin-top:32px">

    {{-- ================================================================
         Formulir
         ================================================================ --}}
    <div class="pb-kartu">
        <h3>Apa yang bermasalah?</h3>

        <form method="POST" action="{{ route('pesanan.retur.simpan', $order) }}"
              enctype="multipart/form-data">
            @csrf

            <div class="pb-bidang">
                <label>Alasan pengajuan</label>

                {{--
                    Pilihan tetap, bukan isian bebas.

                    Terlihat lebih membatasi, tapi justru itu gunanya: dengan
                    empat pilihan ini, admin bisa merekap "cacat cetak naik tiga
                    kali bulan ini" — angka yang dipakai memperbaiki proses
                    produksi.

                    Dengan isian bebas, "cacat", "cetaknya jelek", dan "hasilnya
                    buram" terhitung sebagai tiga masalah berbeda, dan
                    pertanyaan itu tidak bisa dijawab query apa pun.

                    Penjelasan bebasnya tetap ada di kolom berikutnya.
                --}}
                @foreach ($alasan as $kode => $label)
                    <label class="pb-kartu pb-kartu--rapat"
                           style="display:block; cursor:pointer; margin-bottom:8px">
                        <input type="radio" name="reason" value="{{ $kode }}"
                               {{ old('reason') === $kode ? 'checked' : '' }}>
                        <strong>{{ $label }}</strong>
                        <p class="pb-kecil pb-samar" style="margin:4px 0 0 22px">
                            @switch($kode)
                                @case(App\Models\OrderReturn::REASON_CACAT_CETAK)
                                    Warna meleset, tulisan buram, halaman kotor, jilidan lepas.
                                    @break
                                @case(App\Models\OrderReturn::REASON_SALAH_SPESIFIKASI)
                                    Ukuran, jenis kertas, atau finishing tidak sesuai yang dipesan.
                                    @break
                                @case(App\Models\OrderReturn::REASON_RUSAK_PENGIRIMAN)
                                    Barangnya benar, tapi rusak di jalan — terlipat, basah, penyok.
                                    @break
                                @case(App\Models\OrderReturn::REASON_JUMLAH_KURANG)
                                    Jumlah yang diterima lebih sedikit dari yang dipesan.
                                    @break
                            @endswitch
                        </p>
                    </label>
                @endforeach

                @error('reason') <p class="pb-salah">{{ $message }}</p> @enderror
            </div>

            <div class="pb-bidang">
                <label for="description">Penjelasan</label>
                <textarea id="description" name="description"
                          class="pb-area @error('description') salah @enderror"
                          style="min-height:130px"
                          placeholder="Ceritakan sedetail mungkin: bagian mana yang bermasalah, berapa banyak, dan apa yang Anda harapkan.">{{ old('description') }}</textarea>
                <p class="pb-bidang__bantuan">
                    Minimal 20 karakter. Penjelasan yang jelas membuat peninjauan lebih
                    cepat — kami tidak perlu menelepon untuk bertanya lagi.
                </p>
                @error('description') <p class="pb-salah">{{ $message }}</p> @enderror
            </div>

            <div class="pb-bidang">
                <label for="photo_path">Foto bukti <span class="pb-samar">(opsional)</span></label>
                <input type="file" id="photo_path" name="photo_path"
                       class="pb-input @error('photo_path') salah @enderror"
                       accept="image/jpeg,image/png,image/webp">
                <p class="pb-bidang__bantuan">
                    JPG, PNG, atau WEBP, maksimal 2 MB. Tidak wajib — sebagian masalah
                    memang tidak terlihat di foto, misalnya jumlah yang kurang.
                </p>
                @error('photo_path') <p class="pb-salah">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="pb-tombol pb-tombol--utama pb-tombol--lebar">
                <x-ikon nama="balik" /> Kirim Pengajuan
            </button>
        </form>
    </div>

    {{-- ================================================================
         Penjelasan proses
         ================================================================ --}}
    <div>
        <div class="pb-kartu pb-kartu--rapat">
            <p class="pb-label">Yang terjadi setelah ini</p>

            <ul class="pb-alur" style="margin-top:12px">
                <li class="kini">
                    <p class="pb-alur__judul">Pengajuan dikirim</p>
                    <p class="pb-kecil pb-timpa" style="margin:4px 0 0">
                        Status pesanan Anda tidak berubah selama ditinjau.
                    </p>
                </li>
                <li>
                    <p class="pb-alur__judul">Kami tinjau</p>
                    <p class="pb-kecil pb-timpa" style="margin:4px 0 0">
                        Admin memeriksa keluhan Anda bersama catatan produksi dan
                        pengirimannya.
                    </p>
                </li>
                <li>
                    <p class="pb-alur__judul">Keputusan</p>
                    <p class="pb-kecil pb-timpa" style="margin:4px 0 0">
                        <strong>Cetak ulang</strong> &mdash; pesanan dikerjakan ulang tanpa
                        biaya tambahan, lalu dikirim lagi.<br>
                        <strong>Pengembalian dana</strong> &mdash; nominalnya kami kembalikan
                        sesuai bagian yang bermasalah.
                    </p>
                </li>
                <li>
                    <p class="pb-alur__judul">Selesai</p>
                    <p class="pb-kecil pb-timpa" style="margin:4px 0 0">
                        Hasilnya muncul di halaman pesanan ini.
                    </p>
                </li>
            </ul>
        </div>

        <div class="pb-kartu pb-kartu--rapat" style="margin-top:16px">
            <p class="pb-label">Pesanan yang dikeluhkan</p>
            @foreach ($order->items as $item)
                <div style="padding:8px 0; border-bottom:1px solid var(--pb-garis)">
                    <p style="margin:0; font-size:.9375rem; font-weight:600">{{ $item->category_name }}</p>
                    <p class="pb-kecil pb-angka pb-samar" style="margin:0">
                        {{ $item->ringkasanSpesifikasi() }}
                    </p>
                </div>
            @endforeach

            @if ($order->shipmentTerakhir)
                <p class="pb-kecil pb-samar" style="margin:12px 0 0">
                    Dikirim via {{ $order->shipmentTerakhir->courier }},
                    diterima {{ waktu_id($order->shipmentTerakhir->delivered_at) }}.
                </p>
            @endif
        </div>
    </div>
</div>

@endsection
