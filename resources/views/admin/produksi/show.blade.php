@extends('layouts.app')

@section('judul', 'Produksi ' . $order->order_code)

@section('isi')

{{--
    DETAIL PRODUKSI SATU PESANAN — Tahap 14
    ==========================================================================

    Di sinilah operator bekerja. Tata letaknya dua kolom (pb-kisi-2):

      kolom lebar   empat tahap kerja, satu kartu per tahap
      kolom sempit  identitas pesanan, barang, dan riwayat status

    Tombol yang muncul di tiap kartu tahap ditentukan STATUS tahap itu, dan
    tidak ada satu pun if soal peran di view ini — operator dan admin melihat
    halaman yang sama persis.
--}}

<div class="pb-baris pb-baris--rata">
    <div>
        <p class="pb-label" style="margin-bottom:4px">Pesanan</p>
        <h1 class="pb-angka" style="margin-bottom:4px">{{ $order->order_code }}</h1>
        <p class="pb-timpa" style="margin:0">
            {{ $order->user->name }}
            @if ($order->user->phone)
                &middot; <span class="pb-angka">{{ $order->user->phone }}</span>
            @endif
        </p>
    </div>

    <div class="pb-baris" style="gap:8px">
        <span class="pb-lencana pb-lencana--{{ $order->warnaStatus() }}">
            {{ $order->labelStatus() }}
        </span>
        <a href="{{ route('panel.produksi.index') }}" class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
            Kembali ke papan kerja
        </a>
    </div>
</div>

{{-- Pemberitahuan kalau pesanan ini sedang dicetak ulang akibat return. --}}
@php
    $returCetakUlang = $order->returns
        ->firstWhere('resolution', App\Models\OrderReturn::RESOLUTION_CETAK_ULANG);
@endphp

@if ($returCetakUlang && $returCetakUlang->status !== App\Models\OrderReturn::STATUS_SELESAI)
    <div class="pb-kabar pb-kabar--perhatian" style="margin-top:24px">
        <p style="margin:0">
            <x-ikon nama="balik" />
            <strong>Ini pekerjaan cetak ulang.</strong>
            Pesanan ini kembali ke produksi karena return disetujui dengan alasan
            <em>{{ $returCetakUlang->labelAlasan() }}</em>.
        </p>
        <p class="pb-kecil" style="margin:8px 0 0">
            Keluhan pelanggan: {{ $returCetakUlang->description }}
        </p>
        @if ($returCetakUlang->admin_note)
            <p class="pb-kecil" style="margin:8px 0 0">
                Catatan admin: {{ $returCetakUlang->admin_note }}
            </p>
        @endif
    </div>
@endif

<div class="pb-kisi-2" style="margin-top:32px">

    {{-- ================================================================
         KOLOM LEBAR — empat tahap kerja
         ================================================================ --}}
    <div>
        <x-tahap-produksi :tahap="$tahap" />

        @if ($tahap->isEmpty())
            <div class="pb-kartu" style="margin-top:24px">
                <p style="margin:0">Tahap produksi belum dibuat untuk pesanan ini.</p>
                <p class="pb-kecil pb-samar" style="margin:8px 0 0">
                    Empat baris tahap dibuat otomatis saat Admin memverifikasi bukti
                    pembayaran DP. Kalau pesanan ini sudah berstatus Antrian Produksi
                    tapi tahapnya kosong, berarti DP-nya diverifikasi sebelum modul
                    produksi dipasang — minta Admin memeriksanya.
                </p>
            </div>
        @endif

        @foreach ($tahap as $t)
            @php
                /*
                 | Tahap sebelumnya yang belum selesai. Kalau ada, tahap ini
                 | belum boleh dimulai.
                 |
                 | Dihitung di sini dan dipakai dua kali di bawah — untuk
                 | menyembunyikan tombol DAN untuk menjelaskan kenapa.
                 | Menampilkan tombol tanpa penjelasan membuat operator mengira
                 | halamannya rusak; menyembunyikannya tanpa penjelasan sama saja.
                 |
                 | Pemeriksaan yang sama ada di OrderWorkflowService::mulaiTahap().
                 | Yang di sini merapikan tampilan, yang di sana yang menjaga.
                 */
                $terhalang = $tahap
                    ->where('sort_order', '<', $t->sort_order)
                    ->reject(fn ($s) => $s->isSelesai());
            @endphp

            <div class="pb-kartu {{ $t->isBerjalan() ? 'pb-kartu--naik' : '' }}"
                 style="margin-top:16px; border-left:3px solid {{ match ($t->status) {
                     App\Models\ProductionStage::STATUS_SELESAI  => 'var(--pb-cyan)',
                     App\Models\ProductionStage::STATUS_BERJALAN => 'var(--pb-ungu)',
                     default                                     => 'var(--pb-garis)',
                 } }}">

                <div class="pb-baris pb-baris--rata">
                    <div>
                        <h3 style="margin-bottom:2px">
                            <span class="pb-angka pb-samar">{{ $t->sort_order }}.</span>
                            {{ $t->labelTahap() }}
                        </h3>
                        <p class="pb-kecil pb-samar" style="margin:0">
                            {{ App\Models\ProductionStage::STAGE_KETERANGAN[$t->stage] }}
                        </p>
                    </div>
                    <span class="pb-lencana pb-lencana--{{ $t->warnaStatus() }}">
                        {{ $t->labelStatus() }}
                    </span>
                </div>

                {{-- Jejak waktu dan operator. Hanya ditampilkan kalau ada
                     isinya, supaya tahap yang belum tersentuh tidak penuh
                     tanda hubung. --}}
                @if ($t->operator || $t->started_at || $t->finished_at)
                    <table class="pb-tabel" style="margin-top:16px">
                        <tbody>
                            @if ($t->operator)
                                <tr><th style="width:38%">Operator</th><td>{{ $t->operator->name }}</td></tr>
                            @endif
                            @if ($t->started_at)
                                <tr><th>Mulai</th><td class="pb-angka">{{ waktu_id($t->started_at) }}</td></tr>
                            @endif
                            @if ($t->finished_at)
                                <tr><th>Selesai</th><td class="pb-angka">{{ waktu_id($t->finished_at) }}</td></tr>
                                <tr><th>Lama pengerjaan</th><td>{{ $t->durasi() ?? '—' }}</td></tr>
                            @endif
                        </tbody>
                    </table>
                @endif

                @if ($t->note)
                    <div class="pb-kabar pb-kabar--info" style="margin-top:16px; margin-bottom:0">
                        <p class="pb-kecil" style="margin:0">
                            <strong>Catatan operator:</strong> {{ $t->note }}
                        </p>
                    </div>
                @endif

                {{-- ------------------------------------------------------
                     Aksi, menurut status tahap
                     ------------------------------------------------------ --}}
                <div class="pb-kartu__kaki">

                    @if ($t->status === App\Models\ProductionStage::STATUS_MENUNGGU)

                        @if ($terhalang->isNotEmpty())
                            <p class="pb-kecil pb-samar" style="margin:0">
                                <x-ikon nama="jam" />
                                Belum bisa dimulai. Selesaikan dulu
                                <strong>{{ $terhalang->map->labelTahap()->implode(', ') }}</strong>.
                            </p>
                        @else
                            <form method="POST" action="{{ route('panel.produksi.tahap.mulai', $t) }}">
                                @csrf
                                <button type="submit" class="pb-tombol pb-tombol--utama pb-tombol--kecil">
                                    <x-ikon nama="panah" /> Mulai Tahap Ini
                                </button>
                                <span class="pb-kecil pb-samar" style="margin-left:12px">
                                    Dicatat atas nama {{ auth()->user()->name }}
                                </span>
                            </form>
                        @endif

                    @elseif ($t->isBerjalan())

                        {{-- Satu formulir, dua kegunaan: catatan boleh disimpan
                             sendiri, atau sekaligus menyelesaikan tahap.

                             Dua tombol submit dengan formaction berbeda. Lebih
                             sederhana daripada dua formulir berisi textarea
                             kembar, yang membuat operator bingung harus menulis
                             di kotak yang mana. --}}
                        <form method="POST" action="{{ route('panel.produksi.tahap.selesai', $t) }}">
                            @csrf

                            <div class="pb-bidang" style="margin-bottom:12px">
                                <label for="note-{{ $t->id }}">
                                    Catatan pengerjaan <span class="pb-samar">(opsional)</span>
                                </label>
                                <textarea id="note-{{ $t->id }}" name="note" class="pb-area"
                                          style="min-height:80px"
                                          placeholder="Contoh: kertas Book Paper habis, diganti HVS 80gr atas persetujuan pelanggan.">{{ old('note', $t->note) }}</textarea>
                                <p class="pb-bidang__bantuan">
                                    Dibaca admin dan ikut tersimpan di riwayat tahap.
                                </p>
                            </div>

                            <div class="pb-baris" style="gap:8px">
                                <button type="submit" class="pb-tombol pb-tombol--utama pb-tombol--kecil">
                                    <x-ikon nama="cek" /> Selesaikan Tahap
                                </button>

                                <button type="submit"
                                        formaction="{{ route('panel.produksi.tahap.catatan', $t) }}"
                                        class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
                                    <x-ikon nama="sunting" /> Simpan Catatan Saja
                                </button>
                            </div>
                        </form>

                        @if ($t->sort_order === $tahap->count())
                            <p class="pb-kecil pb-samar" style="margin:12px 0 0">
                                <x-ikon nama="info" />
                                Ini tahap terakhir. Menyelesaikannya akan memindahkan status
                                pesanan
                                @if ($order->lunas())
                                    langsung ke <strong>Siap Dikirim</strong>, karena pesanan sudah lunas.
                                @else
                                    ke <strong>Menunggu Pelunasan</strong>.
                                @endif
                            </p>
                        @endif

                    @else

                        {{-- Tahap selesai. Catatannya masih boleh diperbaiki —
                             operator sering ingat detail setelah tahapnya ditutup. --}}
                        <form method="POST" action="{{ route('panel.produksi.tahap.catatan', $t) }}">
                            @csrf
                            <details>
                                <summary class="pb-kecil pb-samar" style="cursor:pointer">
                                    Perbaiki catatan tahap ini
                                </summary>
                                <div class="pb-bidang" style="margin:12px 0">
                                    <textarea name="note" class="pb-area" style="min-height:70px">{{ $t->note }}</textarea>
                                </div>
                                <button type="submit" class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
                                    <x-ikon nama="sunting" /> Simpan
                                </button>
                            </details>
                        </form>

                    @endif
                </div>
            </div>
        @endforeach

        {{-- Kalau produksi sudah beres, tunjukkan langkah berikutnya supaya
             operator tidak menunggu tombol yang tidak akan muncul. --}}
        @if ($order->produksiSelesai())
            <div class="pb-kabar pb-kabar--berhasil" style="margin-top:24px">
                <p style="margin:0">
                    <x-ikon nama="cek" />
                    <strong>Produksi pesanan ini selesai.</strong>
                    Status pesanan sekarang {{ $order->labelStatus() }}.
                </p>
                <p class="pb-kecil" style="margin:8px 0 0">
                    @if ($order->status === App\Models\Order::STATUS_MENUNGGU_PELUNASAN)
                        Langkah berikutnya ada di tangan pelanggan: melunasi sisa tagihan
                        {{ rupiah($order->sisaTagihan()) }}. Pesanan pindah ke Siap Dikirim
                        sendiri begitu Admin memverifikasi buktinya.
                    @elseif ($order->status === App\Models\Order::STATUS_SIAP_KIRIM)
                        Langkah berikutnya ada di modul pengiriman: mengemas paket dan
                        mencetak surat jalan.
                    @endif
                </p>
            </div>
        @endif
    </div>

    {{-- ================================================================
         KOLOM SEMPIT — identitas, barang, riwayat
         ================================================================ --}}
    <div>
        <div class="pb-kartu pb-kartu--rapat">
            <p class="pb-label">Barang yang dicetak</p>
            @foreach ($order->items as $item)
                <div style="padding:10px 0; border-bottom:1px solid var(--pb-garis)">
                    <p style="margin:0 0 2px; font-weight:600; font-size:.9375rem">
                        {{ $item->category_name }}
                    </p>
                    <p class="pb-kecil pb-angka pb-samar" style="margin:0">
                        {{ $item->ringkasanSpesifikasi() }}
                    </p>
                    @if ($item->notes)
                        <p class="pb-kecil" style="margin:6px 0 0">
                            <x-ikon nama="info" /> {{ $item->notes }}
                        </p>
                    @endif
                    @if ($item->design_file_path)
                        <p class="pb-kecil" style="margin:6px 0 0">
                            <a href="{{ asset('storage/' . $item->design_file_path) }}" target="_blank">
                                <x-ikon nama="unggah" /> Berkas desain pelanggan
                            </a>
                        </p>
                    @endif
                </div>
            @endforeach

            @if ($order->notes)
                <p class="pb-label" style="margin-top:16px">Catatan pelanggan</p>
                <p class="pb-kecil" style="margin:0">{{ $order->notes }}</p>
            @endif

            @if ($order->admin_notes)
                <p class="pb-label" style="margin-top:16px">Catatan internal</p>
                <p class="pb-kecil" style="margin:0">{{ $order->admin_notes }}</p>
            @endif
        </div>

        <div class="pb-kartu pb-kartu--rapat" style="margin-top:16px">
            <p class="pb-label">Riwayat status</p>
            <ul class="pb-alur">
                @foreach ($order->statusLogs as $log)
                    <li class="{{ $loop->last ? 'kini' : 'lewat' }}">
                        <p class="pb-alur__judul">{{ $log->labelStatus() }}</p>
                        <p class="pb-alur__waktu">
                            {{ waktu_id($log->created_at) }} &middot; {{ $log->labelPelaku() }}
                        </p>
                        @if ($log->note)
                            <p class="pb-kecil pb-timpa" style="margin:4px 0 0">{{ $log->note }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>

@endsection
