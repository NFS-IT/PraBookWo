<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Cetak') &middot; {{ config('app.name') }}</title>

    {{--
        LAYOUT KHUSUS CETAK
        ======================================================================

        Berkas ini TIDAK memuat praroroball.css, dan itu keputusan utama di
        sini. Tema utama berlatar midnight indigo dengan teks terang — bagus
        di layar, bencana di atas kertas: printer menyemprotkan tinta ke
        seluruh permukaan halaman, dan satu kartrid habis dalam beberapa
        lembar surat jalan.

        Jadi gayanya ditulis ulang dari nol, hitam di atas putih, dan ditanam
        di dalam berkas ini sendiri — bukan sebagai berkas CSS terpisah di
        public/. Alasannya: gaya ini cuma dipakai satu jenis halaman, dan
        berkas CSS terpisah berarti satu permintaan HTTP lagi untuk sesuatu
        yang panjangnya kurang dari seratus baris.

        @media print mengatur apa yang hilang saat benar-benar dicetak:
        tombol, latar abu-abu, dan bingkai lembar.
    --}}
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 24px;
            background: #F4F4F7;
            color: #15161C;
            font-family: 'Instrument Sans', system-ui, -apple-system, 'Segoe UI', Arial, sans-serif;
            font-size: 13px;
            line-height: 1.5;
        }

        .lembar {
            max-width: 800px;
            margin-inline: auto;
            background: #FFFFFF;
            border: 1px solid #D8D9E0;
            padding: 32px;
        }

        /* Angka monospace bertabular, sama alasannya dengan tema utama:
           kolom nominal harus lurus ke bawah supaya mudah diperiksa. */
        .angka {
            font-family: 'Red Hat Mono', 'Consolas', 'Courier New', monospace;
            font-variant-numeric: tabular-nums;
        }

        h1 { font-size: 20px; margin: 0 0 4px; letter-spacing: -.2px; }
        h2 { font-size: 14px; margin: 24px 0 8px; text-transform: uppercase; letter-spacing: .6px; color: #5A5C6B; }
        p  { margin: 0 0 6px; }

        .kop { display: flex; justify-content: space-between; gap: 24px; border-bottom: 2px solid #15161C; padding-bottom: 16px; }
        .kop__merek { font-size: 22px; font-weight: 700; letter-spacing: -.4px; }
        .kop__kanan { text-align: right; }

        .label { font-size: 10px; text-transform: uppercase; letter-spacing: .6px; color: #70727F; margin: 0 0 2px; }
        .samar { color: #70727F; }
        .kecil { font-size: 11px; }

        .kolom-2 { display: flex; gap: 24px; margin-top: 20px; }
        .kolom-2 > div { flex: 1; }

        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #E2E3EA; vertical-align: top; }
        th { font-size: 10px; text-transform: uppercase; letter-spacing: .5px; color: #70727F; background: #F7F7FA; }
        .kanan { text-align: right; }
        tr.total td { border-top: 2px solid #15161C; border-bottom: none; font-weight: 700; }

        .kotak { border: 1px solid #D8D9E0; padding: 12px; }

        /* Dua kotak tanda tangan di bawah surat jalan. Tanpa ini, lembar yang
           sudah dicetak tidak bisa dipakai sebagai bukti serah terima — dan
           bukti serah terima itulah seluruh gunanya surat jalan. */
        .ttd { display: flex; gap: 24px; margin-top: 32px; }
        .ttd > div { flex: 1; }
        .ttd__garis { margin-top: 56px; border-top: 1px solid #15161C; padding-top: 6px; font-size: 11px; }

        .aksi { max-width: 800px; margin: 0 auto 16px; display: flex; gap: 8px; justify-content: flex-end; }

        .tombol {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 16px; border-radius: 8px; border: 1px solid #15161C;
            background: #15161C; color: #FFFFFF;
            font: inherit; font-weight: 600; font-size: 12px;
            text-decoration: none; cursor: pointer;
        }
        .tombol--garis { background: #FFFFFF; color: #15161C; }

        @media print {
            body { background: #FFFFFF; padding: 0; }
            .lembar { border: none; padding: 0; max-width: none; }
            .aksi { display: none; }
        }
    </style>
</head>
<body>

    <div class="aksi">
        @yield('aksi')

        {{-- window.print() membuka dialog cetak browser. Satu-satunya
             JavaScript di halaman ini, dan halamannya tetap berguna tanpa
             dia — pengguna masih bisa menekan Ctrl+P. --}}
        <button type="button" class="tombol" onclick="window.print()">Cetak Lembar Ini</button>
    </div>

    <div class="lembar">
        @yield('isi')
    </div>

</body>
</html>
