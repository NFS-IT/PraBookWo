<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{--
        Judul halaman. @yield mengambil isi @section('judul') dari view anak;
        kalau view itu tidak menyediakannya, dipakai nilai kedua sebagai
        cadangan. Jadi tiap halaman cukup menulis judulnya sendiri tanpa
        mengulang nama aplikasi.
    --}}
    <title>@yield('judul', 'Layanan Percetakan') &middot; {{ config('app.name') }}</title>

    {{--
        URUTANNYA PENTING.

        praroroball.css mendefinisikan token (--pb-pink, --pb-cepat, --pb-r-lg)
        dan kelas dasar. praroroball-efek.css memakai token itu dan menambahkan
        pendar, animasi, serta gambar latar di atasnya.

        Kalau dibalik, berkas efek membaca variabel yang belum ada dan
        aturannya diabaikan diam-diam — tanpa pesan error apa pun.

        asset() menghasilkan URL lengkap dari folder public/. Jangan ditulis
        manual sebagai "/css/..." karena kalau suatu saat project dipasang di
        subfolder, tautan manual akan putus sedangkan asset() ikut menyesuaikan.
    --}}
    <link rel="stylesheet" href="{{ asset('css/praroroball.css') }}">
    <link rel="stylesheet" href="{{ asset('css/praroroball-efek.css') }}">
</head>

{{--
    Kelas pb-berlatar menyalakan gambar tumpukan kertas di latar belakang.
    Hapus satu kata itu dan latarnya kembali polos — sisa temanya tetap utuh.
--}}
<body class="pb-berlatar">

@include('partials.nav')

<main class="pb-wadah pb-isi">

    {{--
        Notifikasi kilat (flash message).

        Controller mengirimnya dengan redirect()->with('berhasil', '...'),
        dan pesannya hanya hidup untuk satu permintaan berikutnya. Ditaruh di
        layout supaya setiap halaman mendapatkannya tanpa perlu diingat-ingat.

        Empat jenis, masing-masing dengan warna garis kiri yang berbeda:
          berhasil   cyan    tindakan selesai
          perhatian  peach   perlu tindakan pengguna
          gagal      merah   ada yang salah
          info       ungu    pemberitahuan biasa
    --}}
    @foreach (['berhasil' => 'cek', 'perhatian' => 'jam', 'gagal' => 'awas', 'info' => 'info'] as $jenis => $ikon)
        @if (session($jenis))
            <div class="pb-kabar pb-kabar--{{ $jenis }}">
                <p><x-ikon :nama="$ikon" /> {{ session($jenis) }}</p>
            </div>
        @endif
    @endforeach

    {{--
        Daftar kesalahan validasi. $errors selalu tersedia di setiap view
        Laravel — kalau tidak ada kesalahan, isinya koleksi kosong, jadi
        aman diperiksa tanpa penjagaan tambahan.

        Pesannya berbahasa Indonesia karena lang/id/validation.php yang
        kita tulis di Tahap 1.
    --}}
    @if ($errors->any())
        <div class="pb-kabar pb-kabar--gagal">
            <p><x-ikon nama="awas" /> <strong>Periksa lagi isian berikut:</strong></p>
            <ul style="margin:8px 0 0; padding-left:20px">
                @foreach ($errors->all() as $pesan)
                    <li class="pb-kecil">{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('isi')

</main>

<footer class="pb-wadah">
    <div class="pb-kaki pb-baris pb-baris--rata">
        <span>{{ config('app.name') }} &mdash; sistem transaksi layanan percetakan</span>
        <span class="pb-angka">{{ tanggal_id(now()) }}</span>
    </div>
</footer>

{{--
    defer membuat berkas diunduh bersamaan dengan HTML, tapi baru dijalankan
    setelah seluruh halaman selesai dibaca. Jadi skrip tidak menghambat
    tampilnya halaman, dan saat dijalankan semua elemen sudah ada.
--}}
<script src="{{ asset('js/praroroball.js') }}" defer></script>

{{-- Tempat skrip khusus satu halaman, diisi dengan @push('skrip'). --}}
@stack('skrip')

</body>
</html>
