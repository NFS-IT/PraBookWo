
@extends('layouts.app')

@section('judul', 'Detail Konsultasi')

@section('isi')

<style>
    .chat-halaman {
        max-width: 900px;
        margin: 0 auto;
    }

    .chat-header {
        padding: 24px;
        margin-bottom: 20px;
        background: var(--pb-lapis-1);
        border: 1px solid var(--pb-garis);
        border-radius: var(--pb-r-lg);
    }

    .chat-header__atas {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 18px;
    }

    .chat-header h1 {
        font-size: 1.8rem;
        margin-bottom: 8px;
        overflow-wrap: anywhere;
    }

    .chat-header p {
        color: var(--pb-teks-samar);
        font-size: .85rem;
        margin: 0;
    }

    .chat-ruang {
        padding: 24px;
        background: var(--pb-lapis-1);
        border: 1px solid var(--pb-garis);
        border-radius: var(--pb-r-lg);
    }

    .chat-ruang__judul {
        padding-bottom: 18px;
        margin-bottom: 22px;
        border-bottom: 1px solid var(--pb-garis);
    }

    .chat-ruang__judul h2 {
        font-size: 1.2rem;
        margin-bottom: 5px;
    }

    .chat-ruang__judul p {
        color: var(--pb-teks-samar);
        font-size: .8rem;
        margin: 0;
    }

    .chat-pesan {
        display: flex;
        flex-direction: column;
        gap: 18px;
        margin-bottom: 24px;
    }

    .chat-pesan__baris {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        max-width: 82%;
    }

    .chat-pesan__baris.milik-saya {
        align-self: flex-end;
        align-items: flex-end;
    }

    .chat-pesan__pengirim {
        margin-bottom: 6px;
        color: var(--pb-teks-samar);
        font-size: .75rem;
    }

    .chat-pesan__isi {
        padding: 14px 17px;
        border: 1px solid var(--pb-garis);
        border-radius: 4px 16px 16px 16px;
        background: var(--pb-lapis-2);
        color: var(--pb-teks);
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        line-height: 1.65;
    }

    .milik-saya .chat-pesan__isi {
        background: rgba(255,92,168,.09);
        border-color: rgba(255,92,168,.28);
        border-radius: 16px 4px 16px 16px;
    }

    .chat-pesan__waktu {
        margin-top: 6px;
        color: var(--pb-teks-samar);
        font-family: var(--pb-angka);
        font-size: .65rem;
    }

    .chat-kosong {
        padding: 35px 15px;
        text-align: center;
        color: var(--pb-teks-samar);
    }

    .chat-form {
        padding-top: 22px;
        border-top: 1px solid var(--pb-garis);
    }

    .chat-form h3 {
        font-size: 1.1rem;
        margin-bottom: 14px;
    }

    .chat-form__aksi {
        display: flex;
        justify-content: flex-end;
        margin-top: 12px;
    }

    .chat-selesai {
        padding: 16px;
        border-radius: var(--pb-r);
        border-left: 3px solid var(--pb-teks-samar);
        background: var(--pb-lapis-2);
        color: var(--pb-teks-lemah);
        font-size: .85rem;
    }

    @media (max-width: 600px) {
        .chat-ruang,
        .chat-header {
            padding: 18px;
        }

        .chat-pesan__baris {
            max-width: 94%;
        }
    }
</style>

<div class="pb-wadah pb-isi chat-halaman">

    {{-- HEADER --}}
    <section class="chat-header pb-masuk">

        <div class="chat-header__atas">
            <a href="{{ route('konsultasi.index') }}"
               class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
                ← Kembali
            </a>

            <span class="pb-lencana pb-lencana--{{ $konsultasi->warnaStatus() }}">
                {{ $konsultasi->labelStatus() }}
            </span>
        </div>

        <h1 class="pb-utama--neon">
            {{ $konsultasi->subject }}
        </h1>

        <p>
            Dibuat {{ tanggal_id($konsultasi->created_at) }}
        </p>
    </section>

    {{-- NOTIFIKASI --}}
    @if(session('berhasil'))
        <div class="pb-kabar pb-kabar--berhasil">
            {{ session('berhasil') }}
        </div>
    @endif

    @if(session('gagal'))
        <div class="pb-kabar pb-kabar--gagal">
            {{ session('gagal') }}
        </div>
    @endif

    @if($errors->any())
        <div class="pb-kabar pb-kabar--gagal">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- RUANG PERCAKAPAN --}}
    <section class="chat-ruang pb-masuk">

        <div class="chat-ruang__judul">
            <h2>Ruang Percakapan</h2>
            <p>Seluruh pesan dalam konsultasi ini tersimpan di akunmu.</p>
        </div>

        <div class="chat-pesan">

            @forelse($konsultasi->messages as $pesan)

                @php
                    $pesanSaya = $pesan->user_id === auth()->id();
                @endphp

                <div class="chat-pesan__baris {{ $pesanSaya ? 'milik-saya' : '' }}">

                    <div class="chat-pesan__pengirim">
                        {{ $pesanSaya ? 'Kamu' : ($pesan->labelPengirim() ?? 'Tim PraRoroBall') }}
                    </div>

                    <div class="chat-pesan__isi">{{ $pesan->body }}</div>

                    <div class="chat-pesan__waktu">
                        {{ waktu_id($pesan->created_at) }}
                    </div>

                </div>

            @empty

                <div class="chat-kosong">
                    Belum ada pesan dalam konsultasi ini.
                </div>

            @endforelse

        </div>

        {{-- FORM BALASAN --}}
        @if(!$konsultasi->isSelesai())

            <form action="{{ route('konsultasi.message.store', $konsultasi) }}"
                  method="POST"
                  class="chat-form">

                @csrf

                <h3>Kirim Pesan</h3>

                <div class="pb-bidang">
                    <textarea
                        name="body"
                        class="pb-area"
                        placeholder="Tulis pesan atau pertanyaan lanjutan..."
                        maxlength="5000"
                        required
                    >{{ old('body') }}</textarea>
                </div>

                <div class="chat-form__aksi">
                    <button type="submit" class="pb-tombol pb-tombol--utama">
                        Kirim Pesan →
                    </button>
                </div>

            </form>

        @else

            <div class="chat-selesai">
                Konsultasi ini telah selesai dan tidak menerima pesan baru.
            </div>

        @endif

    </section>

</div>

@endsection
