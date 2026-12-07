
@extends('layouts.app')

@section('judul', 'Konsultasi Saya')

@section('isi')
<section class="pb-bagian">

    <div class="pb-container">
        <p class="pb-label">Pusat bantuan pelanggan</p>

        <h1 class="pb-utama">Konsultasi Saya</h1>

        <p>
            Punya pertanyaan tentang layanan percetakan?
            Pantau semua percakapanmu di sini.
        </p>

        <a href="{{ route('konsultasi.create') }}" class="pb-tombol">
            + Buat Konsultasi
        </a>
    </div>

    <div class="pb-container" style="margin-top: 2rem;">

        @forelse ($konsultasi as $item)

            <article class="pb-kartu" style="margin-bottom: 1rem;">

                <div>
                    <h3>{{ $item->subject }}</h3>

                    <p>
                        {{ $item->pesanTerakhir?->body ?? 'Belum ada pesan.' }}
                    </p>
                </div>

                <div>
                    <span>
                        {{ $item->labelStatus() }}
                    </span>

                    <p>
                        Aktivitas:
                        {{ $item->last_message_at
                            ? waktu_id($item->last_message_at)
                            : 'Belum ada aktivitas' }}
                    </p>

                    <a href="{{ route('konsultasi.show', $item) }}">
                        Buka Percakapan →
                    </a>
                </div>

            </article>

        @empty

            <div class="pb-kartu">
                <h3>Belum Ada Konsultasi</h3>

                <p>
                    Kamu belum memiliki percakapan.
                    Buat konsultasi jika membutuhkan bantuan.
                </p>

                <a href="{{ route('konsultasi.create') }}" class="pb-tombol">
                    Mulai Konsultasi
                </a>
            </div>

        @endforelse

    </div>

</section>
@endsection
