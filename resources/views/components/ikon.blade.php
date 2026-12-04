{{--
    Komponen ikon PraroroBall
    ==========================================================================

    Dipakai begini:

        <x-ikon nama="keranjang" />
        <x-ikon nama="buku" class="pb-ikon--besar" />
        <x-ikon nama="truk" style="color: var(--pb-cyan)" />

    Semua ikon digambar sebagai garis (stroke), bukan bidang padat (fill),
    dan warnanya mengikuti currentColor. Artinya satu ikon yang sama otomatis
    jadi pink di dalam tombol utama dan cyan di dalam lencana — tanpa versi
    terpisah, tanpa satu pun warna ditulis di sini.

    KENAPA BUKAN FONT IKON DARI CDN

    Font ikon seperti Font Awesome butuh unduhan dari internet setiap halaman
    dibuka. Kalau komputer penguji tidak terhubung internet saat demo, semua
    ikon berubah jadi kotak kosong. SVG yang ditanam langsung tidak punya
    masalah itu, dan tidak berkedip menunggu font selesai diunduh.

    {!! !!} di bawah aman dipakai karena isinya datang dari array tetap di
    file ini sendiri, bukan dari masukan pengguna. Jangan pernah mengisi
    $jalur dari request.
--}}

@props(['nama' => 'info'])

@php
    $jalur = [
        // --- Kategori layanan -------------------------------------------
        'buku'       => '<path d="M4 4.5A2.5 2.5 0 0 1 6.5 2H20v18H6.5A2.5 2.5 0 0 0 4 22Z"/><path d="M4 18.5A2.5 2.5 0 0 1 6.5 16H20"/>',
        'banner'     => '<rect x="3" y="4" width="18" height="11" rx="1.5"/><path d="M7 15v5M17 15v5M3 20h18"/>',
        'poster'     => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h4"/>',
        'kartu'      => '<rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 14h6"/><circle cx="16.5" cy="11" r="2"/>',
        'stiker'     => '<path d="M15 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h9l6-6V5a2 2 0 0 0-2-2Z"/><path d="M15 21v-6h6"/>',

        // --- Navigasi ---------------------------------------------------
        'keranjang'  => '<circle cx="9.5" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.6 12.4a1 1 0 0 0 1 .8h9a1 1 0 0 0 1-.8L21 7H6"/>',
        'nota'       => '<path d="M6 2h9l5 5v15H6Z"/><path d="M15 2v5h5"/><path d="M9 12h7M9 16h5"/>',
        'konsultasi' => '<path d="M21 12a8 8 0 0 1-8 8H8l-5 3 1.2-4.2A8 8 0 0 1 11 4h2a8 8 0 0 1 8 8Z"/>',
        'lacak'      => '<path d="M12 21s7-5.6 7-11a7 7 0 1 0-14 0c0 5.4 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
        'pengguna'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'masuk'      => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5M15 12H3"/>',
        'keluar'     => '<path d="M9 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
        'panel'      => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',

        // --- Tujuh tahap ------------------------------------------------
        'daftar'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 12.5-6.6"/><path d="M17 18h6M20 15v6"/>',
        'pesan'      => '<path d="M5 4h14v16l-7-4-7 4Z"/>',
        'uang'       => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 12h.01M18 12h.01"/>',
        'produksi'   => '<path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="7" rx="2"/><path d="M6 14h12v7H6Z"/>',
        'kirim'      => '<path d="M3 7h11v9H3Z"/><path d="M14 10h3.6l3.4 3.4V16h-7Z"/><circle cx="7" cy="18.5" r="1.7"/><circle cx="17.5" cy="18.5" r="1.7"/>',
        'balik'      => '<path d="M4 10h11a5 5 0 0 1 0 10h-4"/><path d="M8 6 4 10l4 4"/>',

        // --- Aksi & keadaan ---------------------------------------------
        'cek'        => '<path d="M20 6 9 17l-5-5"/>',
        'silang'     => '<path d="M18 6 6 18M6 6l12 12"/>',
        'panah'      => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'unggah'     => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M12 3v13M7 8l5-5 5 5"/>',
        'hitung'     => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M8 6h8M8 11h.01M12 11h.01M16 11h.01M8 15h.01M12 15h.01M16 15h.01M8 19h4M16 19h.01"/>',
        'jam'        => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
        'info'       => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5h.01"/>',
        'awas'       => '<path d="M12 3 2 20h20Z"/><path d="M12 10v4.5M12 17.5h.01"/>',
        'tambah'     => '<path d="M12 5v14M5 12h14"/>',
        'kurang'     => '<path d="M5 12h14"/>',
        'sunting'    => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
    ];

    $isi = $jalur[$nama] ?? $jalur['info'];
@endphp

<svg {{ $attributes->merge(['class' => 'pb-ikon']) }}
     viewBox="0 0 24 24" fill="none" stroke="currentColor"
     stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"
     aria-hidden="true" focusable="false">{!! $isi !!}</svg>
