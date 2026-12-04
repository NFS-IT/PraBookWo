@extends('layouts.app')

@section('judul', 'Daftar')

@section('isi')

<div style="max-width:520px; margin-inline:auto">

    <h1 style="text-align:center">Buat akun</h1>
    <p class="pb-timpa" style="text-align:center; margin-inline:auto">
        Tahap pertama dari tujuh. Setelah ini Anda bisa memesan, melacak,
        dan berkonsultasi.
    </p>

    <form method="POST" action="{{ route('daftar') }}" class="pb-kartu">
        @csrf

        <div class="pb-bidang">
            <label for="name">Nama lengkap</label>
            <input type="text" id="name" name="name"
                   class="pb-input @error('name') salah @enderror"
                   value="{{ old('name') }}"
                   placeholder="Nama sesuai yang ingin tertera di nota"
                   required autofocus autocomplete="name">
            @error('name')
                <p class="pb-salah">{{ $message }}</p>
            @enderror
        </div>

        <div class="pb-bidang">
            <label for="email">Email</label>
            <input type="email" id="email" name="email"
                   class="pb-input @error('email') salah @enderror"
                   value="{{ old('email') }}"
                   placeholder="nama@email.com"
                   required autocomplete="email">
            @error('email')
                <p class="pb-salah">{{ $message }}</p>
            @enderror
            <p class="pb-bidang__bantuan">Dipakai untuk masuk dan menerima kabar pesanan.</p>
        </div>

        <div class="pb-bidang">
            <label for="password">Kata sandi</label>
            <input type="password" id="password" name="password"
                   class="pb-input @error('password') salah @enderror"
                   required autocomplete="new-password">
            @error('password')
                <p class="pb-salah">{{ $message }}</p>
            @enderror
            <p class="pb-bidang__bantuan">Minimal 8 karakter.</p>
        </div>

        <div class="pb-bidang">
            <label for="password_confirmation">Ulangi kata sandi</label>
            {{--
                Nama kolomnya HARUS password_confirmation.

                Aturan 'confirmed' pada kolom 'password' mencari kolom
                bernama "<nama kolom>_confirmation" — itu kesepakatan
                Laravel, bukan pilihan kita. Salah nama sedikit saja,
                validasinya diam-diam selalu gagal.
            --}}
            <input type="password" id="password_confirmation" name="password_confirmation"
                   class="pb-input" required autocomplete="new-password">
        </div>

        <div class="pb-bidang">
            <label for="phone">Nomor telepon <span class="pb-samar">(boleh dikosongkan)</span></label>
            <input type="text" id="phone" name="phone"
                   class="pb-input @error('phone') salah @enderror"
                   value="{{ old('phone') }}"
                   placeholder="08xxxxxxxxxx" autocomplete="tel">
            @error('phone')
                <p class="pb-salah">{{ $message }}</p>
            @enderror
        </div>

        <div class="pb-bidang">
            <label for="address">Alamat <span class="pb-samar">(boleh dikosongkan)</span></label>
            <textarea id="address" name="address"
                      class="pb-area @error('address') salah @enderror"
                      placeholder="Dipakai untuk mengisi otomatis alamat pengiriman saat memesan">{{ old('address') }}</textarea>
            @error('address')
                <p class="pb-salah">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="pb-tombol pb-tombol--utama pb-tombol--lebar">
            <x-ikon nama="daftar" /> Buat Akun
        </button>
    </form>

    <p class="pb-kecil pb-timpa" style="text-align:center; margin-top:24px">
        Sudah punya akun? <a href="{{ route('masuk') }}">Masuk di sini</a>
    </p>

</div>

@endsection
