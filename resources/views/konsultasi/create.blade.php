
@extends('layouts.app')

@section('judul', 'Buat Konsultasi')

@section('isi')

<style>
    .konsultasi-halaman {
        max-width: 1050px;
        margin: 0 auto;
    }

    .konsultasi-hero {
        position: relative;
        padding: 34px;
        margin-bottom: 28px;
        overflow: hidden;
        border: 1px solid var(--pb-garis);
        border-radius: var(--pb-r-xl);
        background:
            radial-gradient(30rem 15rem at 100% 0%,
                rgba(188,108,255,.13), transparent 65%),
            var(--pb-lapis-1);
    }

    .konsultasi-hero::after {
        content: '';
        position: absolute;
        width: 180px;
        height: 180px;
        right: -65px;
        bottom: -100px;
        border-radius: 50%;
        background: var(--pb-pink);
        filter: blur(90px);
        opacity: .18;
        pointer-events: none;
    }

    .konsultasi-hero__label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--pb-cyan);
        font-family: var(--pb-angka);
        font-size: .75rem;
        letter-spacing: 1px;
        margin-bottom: 14px;
    }

    .konsultasi-hero h1 {
        font-size: clamp(2rem, 5vw, 3rem);
        margin-bottom: 12px;
    }

    .konsultasi-hero p {
        color: var(--pb-teks-lemah);
        margin-bottom: 0;
        max-width: 600px;
    }

    .konsultasi-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.7fr) minmax(240px, 1fr);
        gap: 24px;
        align-items: start;
    }

    .konsultasi-form {
        background: var(--pb-lapis-1);
        border: 1px solid var(--pb-garis);
        border-radius: var(--pb-r-lg);
        padding: 28px;
    }

    .konsultasi-form__judul {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 20px;
        margin-bottom: 24px;
        border-bottom: 1px solid var(--pb-garis);
    }

    .konsultasi-form__ikon {
        display: grid;
        place-items: center;
        width: 44px;
        height: 44px;
        flex-shrink: 0;
        border-radius: 12px;
        color: var(--pb-pink);
        background: rgba(255,92,168,.10);
        border: 1px solid rgba(255,92,168,.25);
        font-size: 20px;
    }

    .konsultasi-form__judul h2 {
        font-size: 1.3rem;
        margin: 0 0 3px;
    }

    .konsultasi-form__judul p {
        color: var(--pb-teks-samar);
        font-size: .8rem;
        margin: 0;
    }

    .konsultasi-form .pb-bidang {
        margin-bottom: 22px;
    }

    .konsultasi-form .pb-area {
        min-height: 190px;
    }

    .konsultasi-counter {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin-top: 7px;
        color: var(--pb-teks-samar);
        font-size: .75rem;
    }

    .konsultasi-samping {
        display: grid;
        gap: 16px;
    }

    .konsultasi-info {
        padding: 22px;
        background: var(--pb-lapis-1);
        border: 1px solid var(--pb-garis);
        border-radius: var(--pb-r-lg);
    }

    .konsultasi-info h3 {
        font-size: 1.15rem;
        margin-bottom: 16px;
    }

    .konsultasi-info__item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 16px;
    }

    .konsultasi-info__item:last-child {
        margin-bottom: 0;
    }

    .konsultasi-info__nomor {
        display: grid;
        place-items: center;
        width: 28px;
        height: 28px;
        flex-shrink: 0;
        border-radius: 8px;
        color: var(--pb-cyan);
        background: rgba(0,240,255,.09);
        font-family: var(--pb-angka);
        font-size: .75rem;
    }

    .konsultasi-info__item strong {
        display: block;
        color: var(--pb-teks);
        font-size: .875rem;
        margin-bottom: 3px;
    }

    .konsultasi-info__item p {
        color: var(--pb-teks-samar);
        font-size: .8rem;
        line-height: 1.5;
        margin: 0;
    }

    .konsultasi-privasi {
        padding: 18px;
        border: 1px solid rgba(0,240,255,.2);
        border-radius: var(--pb-r-lg);
        background: rgba(0,240,255,.045);
    }

    .konsultasi-privasi strong {
        display: block;
        color: var(--pb-cyan);
        font-size: .875rem;
        margin-bottom: 6px;
    }

    .konsultasi-privasi p {
        color: var(--pb-teks-lemah);
        font-size: .8rem;
        margin: 0;
    }

    .konsultasi-aksi {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding-top: 20px;
        border-top: 1px solid var(--pb-garis);
    }

    .konsultasi-aksi__catatan {
        color: var(--pb-teks-samar);
        font-size: .75rem;
        margin: 0;
    }

    @media (max-width: 760px) {
        .konsultasi-grid {
            grid-template-columns: 1fr;
        }

        .konsultasi-hero {
            padding: 24px;
        }

        .konsultasi-form {
            padding: 20px;
        }

        .konsultasi-aksi {
            align-items: stretch;
            flex-direction: column-reverse;
        }

        .konsultasi-aksi .pb-tombol {
            width: 100%;
        }
    }
</style>

<div class="pb-wadah pb-isi konsultasi-halaman">

    {{-- HERO --}}
    <section class="konsultasi-hero pb-masuk">
        <div class="konsultasi-hero__label">
            <span>✦</span>
            RUANG KONSULTASI PRAROROBALL
        </div>

        <h1 class="pb-utama pb-utama--neon">
            Ada yang ingin ditanyakan?
        </h1>

        <p>
            Ceritakan kebutuhan cetakmu kepada tim kami.
            Kami siap membantu menemukan solusi dan hasil cetak
            yang paling sesuai dengan kebutuhanmu.
        </p>
    </section>

    {{-- NOTIFIKASI --}}
    @if(session('gagal'))
        <div class="pb-kabar pb-kabar--gagal">
            {{ session('gagal') }}
        </div>
    @endif

    <div class="konsultasi-grid">

        {{-- FORM --}}
        <section class="konsultasi-form pb-masuk">

            <div class="konsultasi-form__judul">
                <div class="konsultasi-form__ikon">✉</div>

                <div>
                    <h2>Mulai Konsultasi</h2>
                    <p>Isi informasi berikut agar kami bisa membantumu.</p>
                </div>
            </div>

            <form action="{{ route('konsultasi.store') }}" method="POST">
                @csrf

                <div class="pb-bidang">
                    <label for="subject">
                        Topik Konsultasi
                    </label>

                    <input
                        type="text"
                        name="subject"
                        id="subject"
                        class="pb-input @error('subject') salah @enderror"
                        placeholder="Contoh: Konsultasi cetak banner untuk acara"
                        value="{{ old('subject') }}"
                        maxlength="255"
                        required
                    >

                    @error('subject')
                        <p class="pb-salah">{{ $message }}</p>
                    @enderror

                    <p class="pb-bidang__bantuan">
                        Buat topik singkat yang menggambarkan kebutuhanmu.
                    </p>
                </div>

                <div class="pb-bidang">
                    <label for="body">
                        Pesan Konsultasi
                    </label>

                    <textarea
                        name="body"
                        id="body"
                        class="pb-area @error('body') salah @enderror"
                        placeholder="Halo tim PraRoroBall, saya ingin bertanya mengenai..."
                        maxlength="5000"
                        required
                    >{{ old('body') }}</textarea>

                    <div class="konsultasi-counter">
                        <span>
                            Jelaskan kebutuhanmu sedetail mungkin.
                        </span>
                        <span id="jumlah-karakter">0 / 5000</span>
                    </div>

                    @error('body')
                        <p class="pb-salah">{{ $message }}</p>
                    @enderror
                </div>

                <div class="konsultasi-aksi">
                    <p class="konsultasi-aksi__catatan">
                        ✦ Tim kami akan meninjau pesanmu.
                    </p>

                    <button type="submit" class="pb-tombol pb-tombol--utama">
                        Kirim Konsultasi
                        <span>→</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- PANDUAN --}}
        <aside class="konsultasi-samping pb-masuk">

            <div class="konsultasi-info">
                <h3>Apa yang bisa dibahas?</h3>

                <div class="konsultasi-info__item">
                    <div class="konsultasi-info__nomor">01</div>
                    <div>
                        <strong>Jenis Produk</strong>
                        <p>Buku, banner, poster, kartu nama, stiker, dan kebutuhan cetak lainnya.</p>
                    </div>
                </div>

                <div class="konsultasi-info__item">
                    <div class="konsultasi-info__nomor">02</div>
                    <div>
                        <strong>Spesifikasi Cetak</strong>
                        <p>Ukuran, bahan, finishing, warna, dan jumlah pesanan.</p>
                    </div>
                </div>

                <div class="konsultasi-info__item">
                    <div class="konsultasi-info__nomor">03</div>
                    <div>
                        <strong>Harga dan Waktu</strong>
                        <p>Tanyakan estimasi biaya dan waktu pengerjaan produkmu.</p>
                    </div>
                </div>
            </div>

            <div class="konsultasi-privasi">
                <strong>◈ Konsultasi yang terorganisir</strong>
                <p>
                    Setiap konsultasi tersimpan dalam akunmu.
                    Kamu dapat kembali membuka percakapan dan melihat
                    balasan tim melalui halaman konsultasi.
                </p>
            </div>

        </aside>
    </div>
</div>

<script>
    const pesan = document.getElementById('body');
    const penghitung = document.getElementById('jumlah-karakter');

    function perbaruiJumlahKarakter() {
        penghitung.textContent = `${pesan.value.length} / 5000`;
    }

    pesan.addEventListener('input', perbaruiJumlahKarakter);
    perbaruiJumlahKarakter();
</script>

@endsection
