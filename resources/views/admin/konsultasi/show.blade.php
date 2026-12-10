@extends('layouts.app')

@section('judul', 'Detail Konsultasi')

@section('isi')
<div class="pb-wadah">
    <div class="pb-isi">

        {{-- HEADER --}}
        <section class="pb-bagian">
            <a href="{{ route('panel.konsultasi.index') }}"
               class="pb-tombol"
               style="display:inline-flex; margin-bottom:16px;">
                ← Kembali ke Konsultasi
            </a>

            <p class="pb-label">LAYANAN PELANGGAN</p>

            <h1 class="pb-utama pb-utama--neon">
                Detail Konsultasi
            </h1>

            <p class="pb-teks-lemah">
                Kelola percakapan dan berikan bantuan kepada pelanggan.
            </p>
        </section>

        {{-- INFORMASI KONSULTASI --}}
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
                        {{ $konsultasi->user?->name ?? 'Pengguna tidak ditemukan' }}
                    </p>

                    <p>
                        <strong>Email:</strong>
                        {{ $konsultasi->user?->email ?? '-' }}
                    </p>

                    <p>
                        <strong>Tanggal konsultasi:</strong>
                        {{ $konsultasi->created_at?->format('d M Y, H:i') ?? '-' }}
                    </p>

                    @if ($konsultasi->order)
                        <p>
                            <strong>Pesanan terkait:</strong>
                            <a href="{{ route('panel.pesanan.show', $konsultasi->order) }}">
                                {{ $konsultasi->order->order_code ?? $konsultasi->order->id }}
                            </a>
                        </p>
                    @else
                        <p>
                            <strong>Jenis konsultasi:</strong>
                            Konsultasi umum
                        </p>
                    @endif
                </div>

            </div>
        </section>

        {{-- RIWAYAT PERCAKAPAN --}}
        <section class="pb-bagian">
            <div class="pb-kepala-bagian">
                <div>
                    <p class="pb-label">RIWAYAT PERCAKAPAN</p>
                    <h2>Pesan Pelanggan dan Admin</h2>
                </div>

                <span class="pb-teks-lemah">
                    {{ $konsultasi->messages->count() }} pesan
                </span>
            </div>

            <div style="
                display:flex;
                flex-direction:column;
                gap:16px;
                margin-top:20px;
            ">

                @forelse ($konsultasi->messages as $pesan)
                    @php
                        $dariAdmin = $pesan->dariAdmin();
                    @endphp

                    <article class="pb-kartu"
                        style="
                            max-width:85%;
                            align-self:{{ $dariAdmin ? 'flex-end' : 'flex-start' }};
                            width:fit-content;
                            min-width:250px;
                        ">

                        <div class="pb-kartu__isi">

                            {{-- IDENTITAS PENGIRIM --}}
                            <div style="
                                display:flex;
                                justify-content:space-between;
                                align-items:center;
                                gap:16px;
                                flex-wrap:wrap;
                                margin-bottom:12px;
                            ">
                                <strong>
                                    {{ $pesan->user?->name ?? 'Pengguna' }}
                                </strong>

                                <span class="pb-lencana {{ $dariAdmin ? 'pb-lencana--ungu' : 'pb-lencana--kuning' }}">
                                    {{ $pesan->labelPengirim() }}
                                </span>
                            </div>

                            {{-- ISI PESAN --}}
                            <div style="
                                white-space:pre-wrap;
                                overflow-wrap:anywhere;
                                line-height:1.7;
                            ">{{ $pesan->body }}</div>

                            {{-- LAMPIRAN --}}
                            @if ($pesan->urlLampiran())
                                <div style="margin-top:14px;">
                                    <a href="{{ $pesan->urlLampiran() }}"
                                       target="_blank"
                                       rel="noopener noreferrer">
                                        <x-ikon nama="lampiran" />
                                        Lihat Lampiran
                                    </a>
                                </div>
                            @endif

                            {{-- WAKTU PESAN --}}
                            <p class="pb-teks-lemah"
                               style="font-size:12px; margin-top:14px; margin-bottom:0;">
                                {{ $pesan->created_at?->format('d M Y, H:i') ?? '-' }}
                            </p>

                        </div>
                    </article>

                @empty
                    <div class="pb-kartu">
                        <div class="pb-kartu__isi">
                            <p class="pb-teks-lemah">
                                Belum ada pesan dalam konsultasi ini.
                            </p>
                        </div>
                    </div>
                @endforelse

            </div>
        </section>

        {{-- FORM BALAS PESAN --}}
        <section class="pb-bagian">
            <div class="pb-kartu">
                <div class="pb-kartu__isi">

                    @if ($konsultasi->isSelesai())

                        <p class="pb-label">KONSULTASI SELESAI</p>

                        <h2>Percakapan telah ditutup</h2>

                        <p class="pb-teks-lemah">
                            Konsultasi ini sudah ditandai selesai.
                            Admin/operator tidak dapat mengirim pesan baru.
                        </p>

                    @else

                        <p class="pb-label">BALAS PELANGGAN</p>

                        <h2>Kirim Pesan</h2>

                        <p class="pb-teks-lemah">
                            Balasan akan langsung muncul di halaman konsultasi pelanggan.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('panel.konsultasi.message.store', $konsultasi) }}"
                            style="margin-top:20px;"
                        >
                            @csrf

                            <div class="pb-formulir">
                                <label for="body">
                                    Isi Pesan
                                </label>

                                <textarea
                                    name="body"
                                    id="body"
                                    rows="5"
                                    maxlength="5000"
                                    required
                                    placeholder="Tuliskan balasan untuk pelanggan..."
                                >{{ old('body') }}</textarea>

                                @error('body')
                                    <p style="color:#ff6b6b; margin-top:6px;">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            <div style="
                                display:flex;
                                justify-content:flex-end;
                                margin-top:16px;
                            ">
                                <button
                                    type="submit"
                                    class="pb-tombol pb-tombol--utama"
                                >
                                    Kirim Balasan
                                </button>
                            </div>
                        </form>

                    @endif

                </div>
            </div>
        </section>

        {{-- TUTUP KONSULTASI --}}
        @unless ($konsultasi->isSelesai())
            <section class="pb-bagian">
                <div class="pb-kartu">
                    <div class="pb-kartu__isi">

                        <p class="pb-label">TINDAKAN ADMIN</p>

                        <h2>Tutup Konsultasi</h2>

                        <p class="pb-teks-lemah">
                            Gunakan tindakan ini jika pertanyaan pelanggan
                            sudah dijawab dan tidak membutuhkan tindak lanjut.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('panel.konsultasi.selesai', $konsultasi) }}"
                            onsubmit="return confirm('Yakin ingin menutup konsultasi ini?')"
                            style="margin-top:16px;"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="pb-tombol"
                            >
                                Tandai Selesai
                            </button>
                        </form>

                    </div>
                </div>
            </section>
        @endunless

    </div>
</div>
@endsection
