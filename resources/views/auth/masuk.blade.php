@extends('layouts.app')

@section('judul', 'Masuk')

@section('isi')

<div style="max-width:440px; margin-inline:auto">

    <h1 style="text-align:center">Masuk</h1>
    <p class="pb-timpa" style="text-align:center; margin-inline:auto">
        Lanjutkan pesanan Anda, atau lacak yang sedang berjalan.
    </p>

    <form method="POST" action="{{ route('masuk') }}" class="pb-kartu">
        {{--
            @csrf menanamkan kolom tersembunyi berisi token acak, dan Laravel
            menolak permintaan POST yang tidak membawanya.

            Gunanya: tanpa token itu, situs lain bisa memasang formulir
            tersembunyi yang mengirim data ke alamat ini memakai sesi
            pengguna yang sedang terbuka — namanya CSRF. Token yang hanya
            dikenal halaman kita sendiri memutus kemungkinan itu.

            Satu baris ini wajib ada di SETIAP formulir POST di project ini.
        --}}
        @csrf

        <div class="pb-bidang">
            <label for="email">Email</label>
            {{--
                old('email') mengisi ulang kolom dengan apa yang tadi diketik,
                supaya pengguna tidak perlu mengetik ulang semuanya ketika
                satu kolom saja yang salah.

                @error('email') hanya berisi kalau kolom INI yang bermasalah.
                Kelas "salah" memerahkan garis tepinya, dan pesannya muncul
                di bawah — warna saja tidak cukup untuk menyampaikan kesalahan.
            --}}
            <input type="email" id="email" name="email"
                   class="pb-input @error('email') salah @enderror"
                   value="{{ old('email') }}"
                   placeholder="nama@email.com"
                   required autofocus autocomplete="email">
            @error('email')
                <p class="pb-salah">{{ $message }}</p>
            @enderror
        </div>

        <div class="pb-bidang">
            <label for="password">Kata sandi</label>
            {{-- Kata sandi TIDAK pernah diisi ulang dengan old(). --}}
            <input type="password" id="password" name="password"
                   class="pb-input @error('password') salah @enderror"
                   required autocomplete="current-password">
            @error('password')
                <p class="pb-salah">{{ $message }}</p>
            @enderror
        </div>

        <div class="pb-bidang">
            <label style="display:flex; align-items:center; gap:8px; font-weight:400">
                {{-- value="1" supaya boolean('ingat') di controller membacanya benar. --}}
                <input type="checkbox" name="ingat" value="1" {{ old('ingat') ? 'checked' : '' }}>
                <span class="pb-kecil">Ingat saya di perangkat ini</span>
            </label>
        </div>

        <button type="submit" class="pb-tombol pb-tombol--utama pb-tombol--lebar">
            <x-ikon nama="masuk" /> Masuk
        </button>
    </form>

    <p class="pb-kecil pb-timpa" style="text-align:center; margin-top:24px">
        Belum punya akun? <a href="{{ route('daftar') }}">Daftar sekarang</a>
    </p>

    {{--
        Kotak akun demo. HAPUS seluruh blok ini sebelum project dipakai
        sungguhan — menampilkan kredensial di halaman masuk adalah hal
        terakhir yang boleh dilakukan aplikasi nyata.

        Di sini dipertahankan supaya penguji bisa langsung mencoba ketiga
        peran tanpa bertanya.
    --}}
    @if (config('app.debug'))
        <div class="pb-kartu pb-kartu--rapat" style="margin-top:24px">
            <p class="pb-label" style="margin:0 0 8px">Akun demo &mdash; kata sandi semuanya <span class="pb-angka">password</span></p>
            <table class="pb-tabel">
                <tbody>
                    <tr><td class="pb-angka pb-kecil">admin@praroroball.test</td><td class="pb-kecil kanan">Administrator</td></tr>
                    <tr><td class="pb-angka pb-kecil">operator@praroroball.test</td><td class="pb-kecil kanan">Operator</td></tr>
                    <tr><td class="pb-angka pb-kecil">dewi@mail.test</td><td class="pb-kecil kanan">Pelanggan</td></tr>
                </tbody>
            </table>
        </div>
    @endif

</div>

@endsection
