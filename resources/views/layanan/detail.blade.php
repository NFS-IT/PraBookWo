
@extends('layouts.app')

@section('judul', $kategori->name)

@section('isi')

    <p class="pb-kecil">
        <a href="{{ route('beranda') }}">&larr; Semua layanan</a>
    </p>

    {{-- KEPALA LAYANAN --}}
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

        <p class="pb-timpa" style="margin-top:16px">
            {{ $kategori->description }}
        </p>

        <div class="pb-kartu pb-kartu--naik pb-baris pb-baris--rata">
            <div>
                <p class="pb-label" style="margin:0">Harga dasar</p>
                <p class="pb-harga pb-harga--besar"
                   data-angka="{{ (int) $kategori->base_price }}"
                   style="margin:4px 0 0">
                    {{ rupiah($kategori->base_price) }}
                </p>
            </div>
            <div style="text-align:right">
                <p class="pb-label" style="margin:0">Dihitung</p>
                <p class="pb-angka" style="margin:4px 0 0">
                    {{ $kategori->labelHargaDasar() }}
                </p>
            </div>
        </div>
    </section>

    {{-- FORM PEMESANAN --}}
    <form method="POST"
          action="{{ route('pesanan.item.store', $kategori) }}">
        @csrf

        <section class="pb-bagian">
            <h2>Spesifikasi pesanan</h2>
            <p class="pb-timpa">
                Lengkapi jumlah dan spesifikasi layanan yang kamu inginkan.
            </p>

            {{-- JUMLAH --}}
            <div class="pb-kartu">
                <label for="quantity">
                    <strong>Jumlah pesanan ({{ $kategori->unit_label }})</strong>
                </label>

                <input
                    type="number"
                    id="quantity"
                    name="quantity"
                    class="pb-input"
                    min="{{ $kategori->min_quantity }}"
                    value="{{ old('quantity', $kategori->min_quantity) }}"
                    required
                >
                <p class="pb-kecil pb-samar">
                    Minimal {{ angka($kategori->min_quantity) }}
                    {{ $kategori->unit_label }}.
                </p>
            </div>

            {{-- JUMLAH HALAMAN --}}
            @if ($kategori->pricing_mode === \App\Models\ServiceCategory::MODE_HALAMAN)
                <div class="pb-kartu" style="margin-top:16px">
                    <label for="pages"><strong>Jumlah halaman</strong></label>
                    <input
                        type="number"
                        id="pages"
                        name="pages"
                        class="pb-input"
                        min="1"
                        value="{{ old('pages', 1) }}"
                        required
                    >
                </div>
            @endif

            {{-- DIMENSI --}}
            @if ($kategori->pricing_mode === \App\Models\ServiceCategory::MODE_LUAS)
                <div class="pb-kartu" style="margin-top:16px">
                    <strong>Ukuran cetakan</strong>

                    <div class="pb-kisi-2" style="margin-top:12px">
                        <div>
                            <label for="width_cm">Lebar (cm)</label>
                            <input
                                type="number"
                                id="width_cm"
                                name="width_cm"
                                class="pb-input"
                                min="0.01"
                                step="0.01"
                                value="{{ old('width_cm') }}"
                                required
                            >
                        </div>

                        <div>
                            <label for="height_cm">Tinggi (cm)</label>
                            <input
                                type="number"
                                id="height_cm"
                                name="height_cm"
                                class="pb-input"
                                min="0.01"
                                step="0.01"
                                value="{{ old('height_cm') }}"
                                required
                            >
                        </div>
                    </div>
                </div>
            @endif
        </section>

        {{-- PILIHAN SPESIFIKASI --}}
        <section class="pb-bagian">
            <h2>Pilihan spesifikasi</h2>
            <p class="pb-timpa">
                Pilih satu opsi untuk setiap kelompok. Opsi bawaan
                sudah dipilih secara otomatis.
            </p>

            @forelse ($kategori->optionGroups as $grup)
                @php
                    $pilihanDefault = $grup->nilaiDefault();
                @endphp

                <div class="pb-kartu" style="margin-bottom:16px">
                    <div class="pb-baris pb-baris--rata">
                        <h3 style="margin:0">{{ $grup->name }}</h3>

                        @unless ($grup->is_required)
                            <span class="pb-lencana pb-lencana--abu">Opsional</span>
                        @endunless
                    </div>

                    @if ($grup->help_text)
                        <p class="pb-kecil pb-samar">
                            {{ $grup->help_text }}
                        </p>
                    @endif

                    @foreach ($grup->optionValues as $nilai)
                        <label style="display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 0; border-bottom:1px solid var(--garis, #ddd)">
                            <span>
                                <input
                                    type="radio"
                                    name="opsi[{{ $grup->id }}]"
                                    value="{{ $nilai->id }}"
                                    {{ old('opsi.' . $grup->id, $pilihanDefault?->id) == $nilai->id ? 'checked' : '' }}
                                    {{ $grup->is_required ? 'required' : '' }}
                                >

                                {{ $nilai->name }}

                                @if ($nilai->is_default)
                                    <span class="pb-lencana pb-lencana--cyan">Bawaan</span>
                                @endif
                            </span>

                            <span class="pb-kecil">
                                {{ $nilai->labelEfek($kategori->pricing_mode) }}
                            </span>
                        </label>
                    @endforeach
                </div>
            @empty
                <div class="pb-kartu">
                    <p class="pb-kecil pb-timpa">
                        Layanan ini tidak memiliki pilihan tambahan.
                    </p>
                </div>
            @endforelse
        </section>

        {{-- CATATAN --}}
        <section class="pb-bagian">
            <div class="pb-kartu">
                <label for="notes"><strong>Catatan pesanan (opsional)</strong></label>
                <textarea
                    id="notes"
                    name="notes"
                    class="pb-input"
                    rows="3"
                    maxlength="1000"
                    placeholder="Tambahkan instruksi khusus jika ada..."
                >{{ old('notes') }}</textarea>
            </div>
        </section>

        {{-- TOMBOL --}}
        <div class="pb-bagian">
            <button type="submit" class="pb-tombol pb-tombol--utama">
                + Tambahkan ke Keranjang
            </button>
        </div>

    </form>

@endsection
