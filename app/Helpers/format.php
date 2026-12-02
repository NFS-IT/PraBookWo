<?php

/*
|--------------------------------------------------------------------------
| Helper Format — PraroroBall
|--------------------------------------------------------------------------
|
| Kumpulan fungsi global untuk memformat angka, tanggal, dan kode pesanan.
| Dimuat oleh Composer lewat blok "autoload.files" di composer.json, jadi
| fungsi-fungsi di sini bisa dipanggil dari controller maupun Blade tanpa
| perlu "use" apa pun.
|
| Setiap fungsi dibungkus function_exists() supaya tidak bentrok kalau
| nanti ada paket lain yang kebetulan memakai nama yang sama.
|
*/

if (! function_exists('rupiah')) {
    /**
     * Ubah angka jadi format rupiah Indonesia: 1250000 -> "Rp 1.250.000"
     *
     * Titik sebagai pemisah ribuan, koma sebagai pemisah desimal —
     * kebalikan dari format bawaan PHP yang mengikuti kaidah Inggris.
     */
    function rupiah(int|float|string|null $angka, bool $denganPrefix = true): string
    {
        $hasil = number_format((float) ($angka ?? 0), 0, ',', '.');

        return $denganPrefix ? 'Rp ' . $hasil : $hasil;
    }
}

if (! function_exists('angka')) {
    /**
     * Format angka biasa tanpa prefix rupiah: 1500 -> "1.500"
     * Dipakai untuk jumlah eksemplar, jumlah halaman, dan sejenisnya.
     */
    function angka(int|float|string|null $angka, int $desimal = 0): string
    {
        return number_format((float) ($angka ?? 0), $desimal, ',', '.');
    }
}

if (! function_exists('tanggal_id')) {
    /**
     * Tanggal panjang berbahasa Indonesia: "2 Desember 2026"
     *
     * translatedFormat() menerjemahkan nama bulan mengikuti APP_LOCALE,
     * yang sudah kita set ke "id" di .env. Kalau dipakai format() biasa,
     * hasilnya tetap "December".
     */
    function tanggal_id($tanggal, string $format = 'j F Y'): string
    {
        if (empty($tanggal)) {
            return '-';
        }

        return \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat($format);
    }
}

if (! function_exists('waktu_id')) {
    /**
     * Tanggal + jam ringkas: "2 Des 2026, 13.18"
     * Dipakai di timeline pelacakan dan riwayat status.
     */
    function waktu_id($tanggal): string
    {
        if (empty($tanggal)) {
            return '-';
        }

        return \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('j M Y, H.i');
    }
}

if (! function_exists('kode_pesanan')) {
    /**
     * Bikin kode pesanan: "PRB-261202-4827"
     *
     * PRB    = singkatan PraroroBall
     * 261202 = tanggal pembuatan (yymmdd), memudahkan admin membaca umur pesanan
     * 4827   = empat digit acak, pembeda antar pesanan di hari yang sama
     *
     * Catatan: fungsi ini TIDAK menjamin keunikan. Pengecekan tabrakan
     * dilakukan di Model Order saat menyimpan (Tahap 3).
     */
    function kode_pesanan(): string
    {
        return sprintf(
            'PRB-%s-%04d',
            now()->format('ymd'),
            random_int(0, 9999)
        );
    }
}

if (! function_exists('luas_m2')) {
    /**
     * Hitung luas dalam meter persegi dari ukuran sentimeter.
     *
     * Dipakai kategori ber-pricing_mode "per_luas" (banner, poster, spanduk).
     * 100 cm x 200 cm -> 2.0 m2
     *
     * Dibuat helper, bukan ditanam di PricingService, supaya view
     * kalkulator bisa menampilkan luasnya tanpa menghitung ulang.
     */
    function luas_m2(int|float|null $lebarCm, int|float|null $tinggiCm): float
    {
        $lebar  = (float) ($lebarCm ?? 0);
        $tinggi = (float) ($tinggiCm ?? 0);

        return round(($lebar / 100) * ($tinggi / 100), 4);
    }
}
