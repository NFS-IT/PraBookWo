    @extends('layouts.app')

    @section('judul', 'Pesanan Masuk')

    @section('isi')
    <div class="pb-wadah">
        <div class="pb-isi">

            <section class="pb-bagian">
                <p class="pb-label">ADMINISTRASI PESANAN</p>

                <h1 class="pb-utama pb-utama--neon">
                    Pesanan Masuk
                </h1>

                <p class="pb-teks-lemah">
                    Kelola pesanan pelanggan yang telah dikirim dan menunggu proses konfirmasi.
                </p>
            </section>

            <section class="pb-kartu">
                <div class="pb-kartu__isi">

                    <div class="pb-kepala-bagian">
                        <div>
                            <h2>Daftar Pesanan</h2>
                            <p class="pb-teks-lemah">
                                {{ $orders->total() }} pesanan tercatat
                            </p>
                        </div>
                    </div>

                    @if ($orders->isEmpty())
                        <div class="pb-kabar pb-kabar--info">
                            Belum ada pesanan yang masuk.
                        </div>
                    @else
                        <div class="pb-tabel-bungkus">
                            <table class="pb-tabel">
                                <thead>
    <tr>
        <th>Kode Pesanan</th>
        <th>Pelanggan</th>
        <th>Jumlah Item</th>
        <th>Total</th>
        <th>Status</th>
        <th>Tanggal Masuk</th>
        <th>Aksi</th>
    </tr>
</thead>

                                <tbody>
                                    @foreach ($orders as $order)
                                        <tr>
                                            <td>
                                                <strong>{{ $order->order_code }}</strong>
                                            </td>

                                            <td>
                                                {{ $order->user?->name ?? 'Pengguna tidak tersedia' }}
                                            </td>

                                            <td>
                                                {{ $order->jumlahItem() }} item
                                            </td>

                                            <td>
                                                Rp{{ number_format($order->total, 0, ',', '.') }}
                                            </td>

                                            <td>
                                                <span class="pb-lencana pb-lencana--ungu">
                                                    {{ $order->labelStatus() }}
                                                </span>
                                            </td>

                                            <td>
                                                {{ $order->submitted_at?->format('d/m/Y H:i') ?? '-' }}
                                            </td>
                                            <td>
    <a href="{{ route('panel.pesanan.show', $order) }}"
       class="pb-tombol pb-tombol--kedua">
        Detail
    </a>
</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="pb-paginasi">
                            {{ $orders->links() }}
                        </div>
                    @endif

                </div>
            </section>

        </div>
    </div>
    @endsection
