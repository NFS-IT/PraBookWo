@extends('layouts.app')

@section('judul', 'Pembayaran Pesanan')

@section('isi')
<div class="pb-wadah">
    <div class="pb-isi">

        <section class="pb-bagian">
            <p class="pb-label">Pusat Pembayaran</p>
            <h1 class="pb-utama pb-utama--neon">Tagihan Pesanan</h1>
            <p class="pb-teks-lemah">
                Kelola pembayaran dan pantau verifikasi pesananmu.
            </p>
        </section>

        @if (session('sukses'))
            <div class="pb-kabar pb-kabar--sukses">
                {{ session('sukses') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="pb-kabar pb-kabar--bahaya">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section class="pb-kartu">
            <div class="pb-baris">
                <div>
                    <p class="pb-label">Kode Pesanan</p>
                    <h2>{{ $order->order_code }}</h2>
                </div>

                <span class="pb-lencana pb-lencana--ungu">
                    {{ $order->labelStatus() }}
                </span>
            </div>

            <div class="pb-divider"></div>

            <div class="pb-kisi-2">
                <div>
                    <p class="pb-teks-lemah">Subtotal</p>
                    <h3>Rp{{ number_format($order->subtotal, 0, ',', '.') }}</h3>
                </div>

                <div>
                    <p class="pb-teks-lemah">Ongkos Kirim</p>
                    <h3>Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</h3>
                </div>

                <div>
                    <p class="pb-teks-lemah">Total Pesanan</p>
                    <h3 class="pb-angka">
                        Rp{{ number_format($order->total, 0, ',', '.') }}
                    </h3>
                </div>

                <div>
                    <p class="pb-teks-lemah">Sudah Dibayar</p>
                    <h3 class="pb-angka">
                        Rp{{ number_format($order->totalDibayar(), 0, ',', '.') }}
                    </h3>
                </div>
            </div>
        </section>

        <section class="pb-kartu">
            <p class="pb-label">Rincian Tagihan</p>
            <h2>Skema Pembayaran</h2>

            <div class="pb-kisi-2">
                <div>
                    <p class="pb-teks-lemah">Uang Muka (50%)</p>
                    <h3>
                        Rp{{ number_format($order->dp_amount, 0, ',', '.') }}
                    </h3>

                    @if ($order->dpSudahDiverifikasi())
                        <span class="pb-lencana pb-lencana--cyan">Sudah dibayar</span>
                    @elseif ($order->dp_amount > 0)
                        <span class="pb-lencana pb-lencana--peach">Belum diverifikasi</span>
                    @else
                        <span class="pb-lencana pb-lencana--abu">Menunggu penetapan admin</span>
                    @endif
                </div>

                <div>
                    <p class="pb-teks-lemah">Sisa Pelunasan</p>
                    <h3>
                        Rp{{ number_format($order->sisaPelunasan(), 0, ',', '.') }}
                    </h3>

                    @if ($order->pembayaranTerverifikasi('pelunasan'))
                        <span class="pb-lencana pb-lencana--cyan">Sudah dibayar</span>
                    @else
                        <span class="pb-lencana pb-lencana--ungu">Belum lunas</span>
                    @endif
                </div>
            </div>
        </section>

        @php
            $jenisPembayaran = null;

            if (
                $order->status === 'menunggu_dp'
                && $order->dp_amount > 0
                && ! $order->pembayaranTerverifikasi('dp')
                && ! $order->payments->contains(fn ($p) => $p->type === 'dp' && $p->status === 'menunggu')
            ) {
                $jenisPembayaran = 'dp';
            }

            if (
                $order->status === 'menunggu_pelunasan'
                && $order->dpSudahDiverifikasi()
                && ! $order->pembayaranTerverifikasi('pelunasan')
                && ! $order->payments->contains(fn ($p) => $p->type === 'pelunasan' && $p->status === 'menunggu')
            ) {
                $jenisPembayaran = 'pelunasan';
            }
        @endphp

        @if ($jenisPembayaran)
            <section class="pb-kartu">
                <p class="pb-label">Kirim Pembayaran</p>
                <h2>
                    {{ $jenisPembayaran === 'dp' ? 'Pembayaran Uang Muka' : 'Pembayaran Pelunasan' }}
                </h2>

                <p class="pb-teks-lemah">
                    Nominal yang harus dibayar:
                </p>

                <h2 class="pb-utama pb-utama--neon">
                    Rp{{ number_format(
                        $jenisPembayaran === 'dp'
                            ? $order->dp_amount
                            : $order->sisaPelunasan(),
                        0,
                        ',',
                        '.'
                    ) }}
                </h2>

                <form
                    action="{{ route('pembayaran.store', $order) }}"
                    method="POST"
                    enctype="multipart/form-data"
                >
                    @csrf

                    <input type="hidden" name="type" value="{{ $jenisPembayaran }}">

                    <div class="pb-bidang">
                        <label for="bank_name">Nama Bank</label>
                        <input
                            class="pb-input"
                            type="text"
                            id="bank_name"
                            name="bank_name"
                            value="{{ old('bank_name') }}"
                            placeholder="Contoh: BCA, BRI, Mandiri"
                            required
                        >
                    </div>

                    <div class="pb-bidang">
                        <label for="sender_name">Nama Pemilik Rekening</label>
                        <input
                            class="pb-input"
                            type="text"
                            id="sender_name"
                            name="sender_name"
                            value="{{ old('sender_name') }}"
                            placeholder="Nama sesuai rekening pengirim"
                            required
                        >
                    </div>

                    <div class="pb-bidang">
                        <label for="transfer_date">Tanggal Transfer</label>
                        <input
                            class="pb-input"
                            type="date"
                            id="transfer_date"
                            name="transfer_date"
                            value="{{ old('transfer_date') }}"
                            max="{{ date('Y-m-d') }}"
                            required
                        >
                    </div>

                    <div class="pb-bidang">
                        <label for="proof">Bukti Transfer</label>
                        <input
                            class="pb-input"
                            type="file"
                            id="proof"
                            name="proof"
                            accept="image/jpeg,image/png,image/webp"
                            required
                        >
                        <small>Format JPG, PNG, atau WEBP. Maksimal 2 MB.</small>
                    </div>

                    <button type="submit" class="pb-tombol--utama">
                        Kirim Bukti Pembayaran
                    </button>
                </form>
            </section>
        @else
            <section class="pb-kartu">
                <p class="pb-label">Informasi Pembayaran</p>

                @if ($order->status === 'menunggu_konfirmasi')
                    <h2>Pesanan sedang menunggu konfirmasi</h2>
                    <p class="pb-teks-lemah">
                        Admin akan mengonfirmasi pesanan dan menetapkan nominal DP sebelum pembayaran dimulai.
                    </p>
                @elseif ($order->payments->contains(fn ($p) => $p->status === 'menunggu'))
                    <h2>Bukti pembayaran sedang diperiksa</h2>
                    <p class="pb-teks-lemah">
                        Mohon tunggu verifikasi admin. Kamu tidak perlu mengirim bukti yang sama lagi.
                    </p>
                @elseif ($order->status === 'selesai')
                    <h2>Pesanan telah selesai</h2>
                    <p class="pb-teks-lemah">
                        Terima kasih telah menggunakan layanan PraroroBall!
                    </p>
                @else
                    <h2>Belum ada pembayaran yang perlu dilakukan</h2>
                    <p class="pb-teks-lemah">
                        Informasi pembayaran akan diperbarui mengikuti perkembangan pesananmu.
                    </p>
                @endif
            </section>
        @endif

        <section class="pb-kartu">
            <p class="pb-label">Riwayat Transaksi</p>
            <h2>Riwayat Pembayaran</h2>

            @forelse ($order->payments as $payment)
                <div class="pb-riwayat-pembayaran">
                    <div>
                        <strong>{{ $payment->labelJenis() }}</strong>
                        <p class="pb-teks-lemah">
                            {{ $payment->created_at->format('d/m/Y H:i') }}
                        </p>
                        <p>
                            Rp{{ number_format($payment->amount, 0, ',', '.') }}
                        </p>
                    </div>

                    <span class="pb-lencana pb-lencana--{{ $payment->warnaStatus() }}">
                        {{ $payment->labelStatus() }}
                    </span>

                    @if ($payment->note)
                        <p class="pb-teks-lemah">
                            Catatan admin: {{ $payment->note }}
                        </p>
                    @endif

                    @if ($payment->urlBukti())
                        <a href="{{ $payment->urlBukti() }}" target="_blank" rel="noopener">
                            Lihat Bukti Transfer
                        </a>
                    @endif
                </div>
            @empty
                <p class="pb-teks-lemah">
                    Belum ada riwayat pembayaran untuk pesanan ini.
                </p>
            @endforelse
        </section>

    </div>
</div>
@endsection
