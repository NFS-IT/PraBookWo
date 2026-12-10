
@extends('layouts.app')

@section('judul', 'Detail Konsultasi')

@section('isi')
<div class="pb-wadah">
    <div class="pb-isi">

        <section class="pb-bagian">
            <p class="pb-label">LAYANAN PELANGGAN</p>

            <h1 class="pb-utama pb-utama--neon">
                Detail Konsultasi
            </h1>

            <p class="pb-teks-lemah">
                Kelola percakapan dan berikan bantuan kepada pelanggan.
            </p>
        </section>

        {{-- Informasi konsultasi --}}
        <section class="pb-kartu">
            <div class="pb-kartu__isi">

                <div class="pb-kepala-bagian">
                    <div>
                        <h2>{{ $konsultasi->subject }}</h2>

                        <p class="pb-teks-lemah">
                            Konsultasi #{{ $konsultasi->id }}
                        </p>
                    </div>

                    <span class="pb-lencana pb-lencana--ungu">
                        {{ $konsultasi->labelStatus() }}
                    </span>
                </div>

                <div class="pb-teks-lemah">
                    <p>
                        <strong>Pelanggan:</strong>
                        {{ $konsultasi->user?->name ?? 'Pengguna tidak tersedia' }}
                    </p>

                    <p>
                        <strong>Email:</strong>
                        {{ $konsultasi->user?->email ?? '-' }}
                    </p>

                    <p>
                        <strong>Pesanan terkait:</strong>
                        @if ($konsultasi->order)
                            {{ $konsultasi->order->order_code }}
                        @else
                            Konsultasi umum
                        @endif
                    </p>

                    <p>
                        <strong>Dibuat:</strong>
                        {{ $konsultasi->created_at?->format('d/m/Y H:i') ?? '-' }}
                    </p>
                </div>

                <a
                    href="{{ route('panel.konsultasi.index') }}"
                    class="pb-tombol pb-tombol--kedua"
                >
                    Kembali ke Daftar
                </a>

            </div>
        </section>

        {{-- Riwayat percakapan --}}
        <section class="pb-kartu">
            <div class="pb-kartu__isi">

                <div class="pb-kepala-bagian">
                    <div>
                        <h2>Riwayat Percakapan</h2>

                        <p class="pb-teks-lemah">
                            {{ $konsultasi->messages->count() }} pesan
                        </p>
                    </div>
                </div>

                @forelse ($konsultasi->messages as $pesan)
                    @php
                        $pesanDariTim = $pesan->user
                            && in_array($pesan->user->role, [
                                \App\Models\User::ROLE_ADMIN,
                                \App\Models\User::ROLE_OPERATOR,
                            ]);
                    @endphp

                    <div class="pb-kartu" style="margin-bottom: 14px;">
                        <div class="pb-kartu__isi">

                            <div class="pb-kepala-bagian">
                                <div>
                                    <strong>
                                        {{ $pesan->labelPengirim() }}
                                    </strong>

                                    <p class="pb-teks-lemah">
                                        {{ $pesanDariTim ? 'Tim PraRoroBall' : 'Pelanggan' }}
                                        ·
                                        {{ $pesan->created_at?->format('d/m/Y H:i') }}
                                    </p>
                                </div>

                                <span class="pb-lencana {{ $pesanDariTim ? 'pb-lencana--ungu' : 'pb-lencana--kuning' }}">
                                    {{ $pesanDariTim ? 'Tim Admin' : 'Pelanggan' }}
                                </span>
                            </div>

                            <p style="white-space: pre-line; overflow-wrap: anywhere;">{{ $pesan->body }}</p>

                            @if ($pesan->urlLampiran())
                                <p>
                                    <a
                                        href="{{ $pesan->urlLampiran() }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Lihat Lampiran
                                    </a>
                                </p>
                            @endif

                        </div>
                    </div>
                @empty
                    <div class="pb-kabar pb-kabar--info">
                        Belum ada pesan dalam konsultasi ini.
                    </div>
                @endforelse

            </div>
        </section>

        {{-- Form balasan --}}
        @if (!$konsultasi->isSelesai())

            <section class="pb-kartu">
                <div class="pb-kartu__isi">

                    <div class="pb-kepala-bagian">
                        <div>
                            <h2>Balas Pesan</h2>

                            <p class="pb-teks-lemah">
                                Balasan akan dikirim kepada pelanggan.
                            </p>
                        </div>
                    </div>

                    <form
                        action="{{ route('panel.konsultasi.message.store', $konsultasi) }}"
                        method="POST"
                    >
                        @csrf

                        <div class="pb-formulir">
                            <label for="body">Isi Pesan</label>

                            <textarea
                                name="body"
                                id="body"
                                rows="5"
                                maxlength="5000"
                                required
                                placeholder="Tuliskan balasan untuk pelanggan..."
                            >{{ old('body') }}</textarea>

                            @error('body')
                                <p class="pb-teks-lemah">{{ $message }}</p>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="pb-tombol pb-tombol--utama"
                        >
                            Kirim Balasan
                        </button>
                    </form>

                </div>
            </section>

            {{-- Selesaikan konsultasi --}}
            <section class="pb-kartu">
                <div class="pb-kartu__isi">

                    <h2>Selesaikan Konsultasi</h2>

                    <p class="pb-teks-lemah">
                        Gunakan tindakan ini jika pertanyaan pelanggan
                        sudah ditangani dan percakapan tidak perlu dilanjutkan.
                    </p>

                    <form
                        action="{{ route('panel.konsultasi.selesai', $konsultasi) }}"
                        method="POST"
                        onsubmit="return confirm('Yakin ingin menyelesaikan konsultasi ini?')"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="pb-tombol pb-tombol--kedua"
                        >
                            Tandai Selesai
                        </button>
                    </form>

                </div>
            </section>

        @else

            <div class="pb-kabar pb-kabar--info">
                Konsultasi ini sudah selesai. Balasan baru tidak dapat dikirim.
            </div>

        @endif

    </div>
</div>
@endsection
