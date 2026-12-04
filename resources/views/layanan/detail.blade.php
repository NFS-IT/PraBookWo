@extends('layouts.app')

@section('judul', $kategori->name)

@section('isi')

    <p class="pb-kecil">
        <a href="{{ route('beranda') }}">&larr; Semua layanan</a>
    </p>

    {{-- ================================================================
         KEPALA
         ================================================================ --}}
    <section class="pb-bagian" style="--aksen: {{ $kategori->accent_color }}">
        <div class="pb-baris" style="gap:16px; align-items:flex-start">
            <span class="pb-ikon-bulat">
                <x-ikon :nama="$kategori->namaIkon()" class="pb-ikon pb-ikon--kartu" />
            </span>
            <div>
                <h1 style="margin-bottom:4px">{{ $kategori->name }}</h1>
                <p class="pb-label" style="margin:0">
                    {{ $kategori->labelMode() }} &middot;
                    minimal {{ angka($kategori->min_quantity) }} {{ $kategori->unit_label }}
                </p>
            </div>
        </div>

        <p class="pb-timpa" style="margin-top:16px">{{ $kategori->description }}</p>

        <div class="pb-kartu pb-kartu--naik pb-baris pb-baris--rata">
            <div>
                <p class="pb-label" style="margin:0">Harga dasar</p>
                {{--
                    data-angka membuat JavaScript menganimasikan angkanya naik
                    dari nol saat halaman dibuka. Isi elemennya sudah ditulis
                    PHP, jadi kalau JavaScript mati, angka yang benar tetap
                    terlihat — cuma tanpa animasi.
                --}}
                <p class="pb-harga pb-harga--besar" data-angka="{{ (int) $kategori->base_price }}" style="margin:4px 0 0">
                    {{ rupiah($kategori->base_price) }}
                </p>
            </div>
            <div style="text-align:right">
                <p class="pb-label" style="margin:0">Dihitung</p>
                <p class="pb-angka" style="margin:4px 0 0">{{ $kategori->labelHargaDasar() }}</p>
            </div>
        </div>
    </section>

    {{-- ================================================================
         PILIHAN SPESIFIKASI
         ================================================================ --}}
    <section class="pb-bagian">
        <h2>Pilihan spesifikasi</h2>
        <p class="pb-timpa">
            Angka di kanan tiap pilihan adalah pengaruhnya terhadap harga dasar.
            Pilihan bertanda <strong>Bawaan</strong> yang terpakai kalau Anda
            tidak mengubah apa-apa.
        </p>

        @forelse ($kategori->optionGroups as $grup)
            <div class="pb-kartu" style="margin-bottom:16px">
                <div class="pb-baris pb-baris--rata">
                    <h3 style="margin:0">{{ $grup->name }}</h3>
                    @unless ($grup->is_required)
                        <span class="pb-lencana pb-lencana--abu">Opsional</span>
                    @endunless
                </div>

                @if ($grup->help_text)
                    <p class="pb-kecil pb-samar" style="margin:4px 0 0">{{ $grup->help_text }}</p>
                @endif

                <table class="pb-tabel" style="margin-top:12px">
                    <tbody>
                        @foreach ($grup->optionValues as $nilai)
                            <tr>
                                <td>
                                    {{ $nilai->name }}
                                    @if ($nilai->is_default)
                                        <span class="pb-lencana pb-lencana--cyan" style="margin-left:8px">Bawaan</span>
                                    @endif
                                </td>
                                {{--
                                    labelEfek() menerima pricing_mode dari luar,
                                    bukan mengambilnya lewat relasi balik ke
                                    kategori. Kalau diambil lewat relasi, tiap
                                    baris di tabel ini menembak dua query
                                    tambahan hanya untuk menulis kata "halaman".
                                --}}
                                <td class="kanan">{{ $nilai->labelEfek($kategori->pricing_mode) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <div class="pb-kartu">
                <p class="pb-kecil pb-timpa" style="margin:0">
                    Layanan ini belum punya pilihan spesifikasi. Harganya dihitung
                    langsung dari harga dasar.
                </p>
            </div>
        @endforelse
    </section>

    <div class="pb-kabar pb-kabar--info">
        <p>
            <x-ikon nama="hitung" />
            <strong>Kalkulator estimasi menyusul.</strong>
            Halaman ini baru menampilkan daftar pilihan. Perhitungan harga
            otomatis dan tombol pesan dibuat di Tahap 8 dan 10.
        </p>
    </div>

@endsection
