
@extends('layouts.app')

@section('judul', 'Detail Pesanan')

@section('isi')
<div class="pb-wadah">
    <div class="pb-isi">

        {{-- HEADER --}}
        <section class="pb-bagian">
            <a href="{{ route('panel.pesanan.index') }}"
               class="pb-teks-lemah">
                ← Kembali ke Pesanan Masuk
            </a>

            <p class="pb-label" style="margin-top: 20px;">
                ADMINISTRASI PESANAN
            </p>

            <h1 class="pb-utama pb-utama--neon">
                Detail Pesanan
            </h1>

            <p class="pb-teks-lemah">
                Informasi lengkap pesanan pelanggan.
            </p>
        </section>

        {{-- IDENTITAS PESANAN --}}
        <section class="pb-kartu pb-bagian">
            <div class="pb-kartu__isi">
                <p class="pb-label">KODE PESANAN</p>

                <h2>{{ $order->order_code }}</h2>

                <div style="margin-top: 12px;">
                    <span class="pb-lencana pb-lencana--ungu">
                        {{ $order->labelStatus() }}
                    </span>
                </div>

                <div class="pb-divider"></div>

                <p class="pb-teks-lemah">Pelanggan</p>
                <h3>{{ $order->user?->name ?? 'Tidak tersedia' }}</h3>

                <p class="pb-teks-lemah">
                    Tanggal pesanan:
                    {{ $order->submitted_at?->format('d/m/Y H:i') ?? '-' }}
                </p>
            </div>
        </section>

        {{-- RINCIAN PRODUK --}}
        <section class="pb-kartu pb-bagian">
            <div class="pb-kartu__isi">
                <h2>Rincian Produk</h2>

                @forelse ($order->items as $item)
                    <div class="pb-divider"></div>

                    <p class="pb-label">
                        PRODUK {{ $loop->iteration }}
                    </p>

                    <h3>{{ $item->category_name }}</h3>

                    <p class="pb-teks-lemah">
                        {{ $item->ringkasanSpesifikasi() }}
                    </p>

                    @if ($item->notes)
                        <p>
                            Catatan produk: {{ $item->notes }}
                        </p>
                    @endif

                    @if ($item->design_file_path)
                        <a href="{{ asset('storage/' . $item->design_file_path) }}"
                           target="_blank"
                           rel="noopener noreferrer">
                            Lihat file desain
                        </a>
                    @endif

                    @if ($item->options->isNotEmpty())
                        <p class="pb-label" style="margin-top: 16px;">
                            OPSI CETAK
                        </p>

                        @foreach ($item->options as $option)
                            <div class="pb-baris">
                                <div>
                                    <strong>{{ $option->group_name }}</strong>
                                    <p class="pb-teks-lemah">
                                        {{ $option->value_name }}
                                    </p>
                                </div>

                                <span>
                                    {{ $option->labelEfek($item->pricing_mode) }}
                                </span>
                            </div>
                        @endforeach
                    @endif

                    <div class="pb-divider"></div>

                    <div class="pb-baris">
                        <span>Harga satuan</span>
                        <strong>{{ rupiah($item->unit_price) }}</strong>
                    </div>

                    <div class="pb-baris">
                        <span>Diskon</span>
                        <strong>{{ rupiah($item->discount_amount) }}</strong>
                    </div>

                    <div class="pb-baris">
                        <strong>Subtotal produk</strong>
                        <strong class="pb-angka">
                            {{ rupiah($item->line_total) }}
                        </strong>
                    </div>

                @empty
                    <div class="pb-kabar pb-kabar--info">
                        Pesanan ini belum memiliki produk.
                    </div>
                @endforelse
            </div>
        </section>

        {{-- RINGKASAN TAGIHAN --}}
        <section class="pb-kartu pb-bagian">
            <div class="pb-kartu__isi">
                <h2>Ringkasan Tagihan</h2>

                <div class="pb-baris">
                    <span>Subtotal produk</span>
                    <strong>{{ rupiah($order->subtotal) }}</strong>
                </div>

                <div class="pb-baris">
                    <span>Ongkos kirim</span>
                    <strong>{{ rupiah($order->shipping_cost) }}</strong>
                </div>

                <div class="pb-divider"></div>

                <div class="pb-baris">
                    <h3>Total Pesanan</h3>
                    <strong class="pb-angka">
                        {{ rupiah($order->total) }}
                    </strong>
                </div>
            </div>
        </section>

        {{-- INFORMASI PENGIRIMAN --}}
        <section class="pb-kartu pb-bagian">
            <div class="pb-kartu__isi">
                <h2>Informasi Penerima</h2>

                <div class="pb-baris">
                    <span class="pb-teks-lemah">Nama penerima</span>
                    <strong>{{ $order->recipient_name ?? '-' }}</strong>
                </div>

                <div class="pb-baris">
                    <span class="pb-teks-lemah">Nomor telepon</span>
                    <strong>{{ $order->recipient_phone ?? '-' }}</strong>
                </div>

                <div style="margin-top: 16px;">
                    <p class="pb-label">ALAMAT PENGIRIMAN</p>
                    <p>{{ $order->shipping_address ?? '-' }}</p>
                </div>

                @if ($order->notes)
                    <div style="margin-top: 16px;">
                        <p class="pb-label">CATATAN PESANAN</p>
                        <p>{{ $order->notes }}</p>
                    </div>
                @endif
            </div>
        </section>

        {{-- STATUS PEMBAYARAN --}}
        <section class="pb-kartu pb-bagian">
            <div class="pb-kartu__isi">
                <h2>Status Pembayaran</h2>

                <div class="pb-baris">
                    <span>Total pesanan</span>
                    <strong>{{ rupiah($order->total) }}</strong>
                </div>

                <div class="pb-baris">
                    <span>Total dibayar</span>
                    <strong>{{ rupiah($order->totalDibayar()) }}</strong>
                </div>

                <div class="pb-baris">
                    <span>Sisa tagihan</span>
                    <strong>{{ rupiah($order->sisaTagihan()) }}</strong>
                </div>
            </div>
        </section>
{{-- RIWAYAT DAN VERIFIKASI PEMBAYARAN --}}
<section class="pb-kartu pb-bagian">
    <div class="pb-kartu__isi">
        <h2>Bukti Pembayaran Pelanggan</h2>

        @forelse ($order->payments as $payment)
            <div class="pb-divider"></div>

            <div class="pb-baris">
                <strong>{{ $payment->labelJenis() }}</strong>

                <span class="pb-lencana pb-lencana--{{ $payment->warnaStatus() }}">
                    {{ $payment->labelStatus() }}
                </span>
            </div>

            <div class="pb-baris">
                <span>Nominal transfer</span>
                <strong class="pb-angka">
                    {{ rupiah($payment->amount) }}
                </strong>
            </div>

            <div class="pb-baris">
                <span>Bank pengirim</span>
                <strong>{{ $payment->bank_name ?? '-' }}</strong>
            </div>

            <div class="pb-baris">
                <span>Nama pengirim</span>
                <strong>{{ $payment->sender_name ?? '-' }}</strong>
            </div>

            <div class="pb-baris">
                <span>Tanggal transfer</span>
                <strong>
                    {{ $payment->transfer_date?->format('d/m/Y') ?? '-' }}
                </strong>
            </div>

            @if ($payment->proof_path)
                <div style="margin-top: 16px;">
                    <a href="{{ $payment->urlBukti() }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="pb-tombol pb-tombol--kedua">
                        Lihat Bukti Transfer
                    </a>
                </div>
            @endif

            @if ($payment->note)
                <div class="pb-kabar pb-kabar--info" style="margin-top: 16px;">
                    Catatan: {{ $payment->note }}
                </div>
            @endif

            @if ($payment->status === \App\Models\Payment::STATUS_MENUNGGU)
                <div class="pb-divider"></div>

                <h3>Verifikasi Pembayaran</h3>

                <form
                    action="{{ route('panel.pesanan.pembayaran.verifikasi', $payment) }}"
                    method="POST"
                    onsubmit="return confirm('Yakin ingin memverifikasi pembayaran ini?')"
                >
                    @csrf

                    <button type="submit" class="pb-tombol pb-tombol--utama">
                        Verifikasi Pembayaran
                    </button>
                </form>

                <div style="margin-top: 20px;">
                    <form
                        action="{{ route('panel.pesanan.pembayaran.tolak', $payment) }}"
                        method="POST"
                    >
                        @csrf

                        <label class="pb-label" for="note-{{ $payment->id }}">
                            ALASAN PENOLAKAN
                        </label>

                        <textarea
                            id="note-{{ $payment->id }}"
                            name="note"
                            class="pb-area"
                            rows="3"
                            minlength="5"
                            maxlength="1000"
                            required
                            placeholder="Contoh: Bukti transfer tidak terbaca."
                        >{{ old('note') }}</textarea>

                        @error('note')
                            <p class="pb-teks-lemah">{{ $message }}</p>
                        @enderror

                        <button
                            type="submit"
                            class="pb-tombol pb-tombol--bahaya"
                            onclick="return confirm('Yakin ingin menolak pembayaran ini?')"
                        >
                            Tolak Pembayaran
                        </button>
                    </form>
                </div>
            @endif

            @if ($payment->verifiedBy)
                <p class="pb-teks-lemah" style="margin-top: 16px;">
                    Diproses oleh: {{ $payment->verifiedBy->name }}
                    <br>
                    Waktu:
                    {{ $payment->verified_at?->format('d/m/Y H:i') ?? '-' }}
                </p>
            @endif

        @empty
            <div class="pb-kabar pb-kabar--info">
                Belum ada bukti pembayaran yang diunggah pelanggan.
            </div>
        @endforelse
    </div>
</section>
{{-- AKSI ADMIN --}}
@if ($order->status === \App\Models\Order::STATUS_MENUNGGU_KONFIRMASI)
    <section class="pb-kartu pb-bagian">
        <div class="pb-kartu__isi">
            <h2>Konfirmasi Pesanan</h2>

            <p class="pb-teks-lemah">
                Jika pesanan disetujui, sistem akan menetapkan
                uang muka sebesar 50% dari total pesanan.
            </p>

            <div class="pb-baris">
                <span>DP yang akan ditetapkan</span>
                <strong class="pb-angka">
                    {{ rupiah(round((float) $order->total * 0.5, 2)) }}
                </strong>
            </div>

            <form action="{{ route('panel.pesanan.konfirmasi', $order) }}"
                  method="POST"
                  onsubmit="return confirm('Yakin ingin mengonfirmasi pesanan ini?')">
                @csrf

                <button type="submit" class="pb-tombol pb-tombol--utama">
                    Konfirmasi Pesanan
                </button>
            </form>
        </div>
    </section>
@endif
    </div>
</div>
{{-- ====================================================================
     TAUTAN KE MODUL LANJUTAN — Tahap 14-16
     ====================================================================

     Satu pesanan disentuh tiga modul setelah pembayaran: produksi,
     pengiriman, dan return. Tanpa bagian ini, admin yang sedang membuka satu
     pesanan harus kembali ke papan kerja lalu mencari kode pesanannya lagi.

     Tautan ditampilkan menurut keadaan pesanan, bukan semuanya sekaligus —
     tombol "Kemas Paket" pada pesanan yang masih diproduksi cuma menghasilkan
     penolakan dari OrderWorkflowService.
     ==================================================================== --}}
<section class="pb-kartu pb-bagian">
    <div class="pb-kartu__isi">
        <h2>Tahap Lanjutan</h2>

        {{-- Produksi --}}
        @if ($order->productionStages->isNotEmpty())
            <div class="pb-baris pb-baris--rata" style="margin-bottom:16px">
                <div style="flex:1">
                    <p class="pb-label" style="margin-bottom:6px">Produksi</p>
                    <x-tahap-produksi :tahap="$order->productionStages" ringkas />
                </div>
                <a href="{{ route('panel.produksi.show', $order) }}"
                   class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
                    <x-ikon nama="produksi" /> Buka Papan Produksi
                </a>
            </div>
        @endif

        {{-- Pengiriman --}}
        @if ($order->status === \App\Models\Order::STATUS_SIAP_KIRIM && $order->shipments->isEmpty())
            <div class="pb-baris pb-baris--rata" style="margin-bottom:16px">
                <div style="flex:1">
                    <p class="pb-label" style="margin-bottom:2px">Pengiriman</p>
                    <p class="pb-kecil pb-samar" style="margin:0">
                        Pesanan sudah lunas dan siap dikemas.
                    </p>
                </div>
                <a href="{{ route('panel.pengiriman.buat', $order) }}"
                   class="pb-tombol pb-tombol--utama pb-tombol--kecil">
                    <x-ikon nama="kirim" /> Kemas &amp; Buat Surat Jalan
                </a>
            </div>
        @endif

        @foreach ($order->shipments as $kiriman)
            <div class="pb-baris pb-baris--rata" style="margin-bottom:16px">
                <div style="flex:1">
                    <p class="pb-label" style="margin-bottom:2px">Kiriman</p>
                    <p class="pb-kecil" style="margin:0">
                        <span class="pb-lencana pb-lencana--{{ $kiriman->warnaStatus() }}">
                            {{ $kiriman->labelStatus() }}
                        </span>
                        {{ $kiriman->courier }}
                        @if ($kiriman->tracking_number)
                            &middot; <span class="pb-angka">{{ $kiriman->tracking_number }}</span>
                        @endif
                    </p>
                </div>
                <a href="{{ route('panel.pengiriman.invoice', $kiriman) }}" target="_blank"
                   class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
                    <x-ikon nama="nota" /> Surat Jalan
                </a>
            </div>
        @endforeach

        {{-- Return --}}
        @foreach ($order->returns as $retur)
            <div class="pb-baris pb-baris--rata" style="margin-bottom:16px">
                <div style="flex:1">
                    <p class="pb-label" style="margin-bottom:2px">Return</p>
                    <p class="pb-kecil" style="margin:0">
                        <span class="pb-lencana pb-lencana--{{ $retur->warnaStatus() }}">
                            {{ $retur->labelStatus() }}
                        </span>
                        {{ $retur->labelAlasan() }}
                        @if ($retur->labelKeputusan())
                            &middot; {{ $retur->labelKeputusan() }}
                        @endif
                    </p>
                </div>
                <a href="{{ route('panel.retur.tinjau', $retur) }}"
                   class="pb-tombol pb-tombol--{{ $retur->isDiajukan() ? 'utama' : 'kedua' }} pb-tombol--kecil">
                    <x-ikon nama="balik" /> {{ $retur->isDiajukan() ? 'Tinjau' : 'Lihat' }}
                </a>
            </div>
        @endforeach

        @if ($order->productionStages->isEmpty() && $order->shipments->isEmpty() && $order->returns->isEmpty())
            <p class="pb-samar" style="margin:0">
                Belum ada tahap lanjutan. Produksi dimulai sendiri setelah bukti
                pembayaran DP diverifikasi di atas.
            </p>
        @endif
    </div>
</section>

@endsection
