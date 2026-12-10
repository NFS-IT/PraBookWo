@extends('layouts.app')

@section('judul', 'Konsultasi Pelanggan')

@section('isi')
<div class="pb-wadah">
    <div class="pb-isi">

        <section class="pb-bagian">
            <p class="pb-label">LAYANAN PELANGGAN</p>

            <h1 class="pb-utama pb-utama--neon">
                Konsultasi Pelanggan
            </h1>

            <p class="pb-teks-lemah">
                Pantau pertanyaan pelanggan, berikan balasan,
                dan kelola percakapan konsultasi.
            </p>
        </section>

        <section class="pb-kartu">
            <div class="pb-kartu__isi">

                <div class="pb-kepala-bagian">
                    <div>
                        <h2>Daftar Konsultasi</h2>
                        <p class="pb-teks-lemah">
                            {{ $konsultasi->total() }} konsultasi tercatat
                        </p>
                    </div>
                </div>

                @if ($konsultasi->isEmpty())
                    <div class="pb-kabar pb-kabar--info">
                        Belum ada konsultasi dari pelanggan.
                    </div>
                @else
                    <div class="pb-tabel-bungkus">
                        <table class="pb-tabel">
                            <thead>
                                <tr>
                                    <th>Pelanggan</th>
                                    <th>Topik</th>
                                    <th>Pesan Terakhir</th>
                                    <th>Status</th>
                                    <th>Aktivitas Terakhir</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($konsultasi as $item)
                                    <tr>
                                        <td>
                                            <strong>
                                                {{ $item->user?->name ?? 'Pengguna tidak tersedia' }}
                                            </strong>
                                        </td>

                                        <td>
                                            {{ $item->subject }}
                                        </td>

                                        <td>
                                            {{ \Illuminate\Support\Str::limit(
                                                $item->pesanTerakhir?->body ?? 'Belum ada pesan',
                                                55
                                            ) }}
                                        </td>

                                        <td>
                                            @php
                                                $warna = match ($item->status) {
                                                    'terbuka' => 'pb-lencana--kuning',
                                                    'dijawab' => 'pb-lencana--ungu',
                                                    'selesai' => 'pb-lencana--hijau',
                                                    default => 'pb-lencana--ungu',
                                                };
                                            @endphp

                                            <span class="pb-lencana {{ $warna }}">
                                                {{ $item->labelStatus() }}
                                            </span>
                                        </td>

                                        <td>
                                            {{ $item->last_message_at?->format('d/m/Y H:i') ?? '-' }}
                                        </td>

                                        <td>
                                            <a
                                                href="{{ route('panel.konsultasi.show', $item) }}"
                                                class="pb-tombol pb-tombol--kedua"
                                            >
                                                Buka
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="pb-paginasi">
                        {{ $konsultasi->links() }}
                    </div>
                @endif

            </div>
        </section>

    </div>
</div>
@endsection
