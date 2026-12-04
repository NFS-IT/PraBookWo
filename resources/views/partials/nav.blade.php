{{--
    Navigasi atas.

    Dipisah dari layout dan dipanggil dengan @include('partials.nav') supaya
    layout tetap terbaca sebagai kerangka halaman, bukan tenggelam di antara
    daftar tautan. Variabel apa pun yang ada di layout otomatis ikut terbaca
    di sini — @include berbagi lingkup dengan pemanggilnya.

    Blok @auth dan @guest belum ada isinya yang bisa dipakai sampai Tahap 7,
    karena rute /masuk dan /daftar baru dibuat di sana. Tautannya sengaja
    ditulis sekarang sebagai # dan ditandai, supaya Tahap 7 cukup menukar
    href-nya saja.
--}}

<nav class="pb-nav">
    <div class="pb-wadah pb-nav__isi">

        <a href="{{ route('beranda') }}" class="pb-nav__merek">Praroro<b>Ball</b></a>

        <div class="pb-nav__tautan">
            {{--
                request()->routeIs() membandingkan nama rute yang sedang
                dibuka dengan nama yang diberikan. Kelas "kini" memberi
                garis bawah pink pada tautan halaman yang sedang aktif.

                Memakai nama rute, bukan mencocokkan URL sebagai teks —
                supaya kalau alamatnya diubah suatu saat, penanda ini ikut
                benar tanpa disentuh.
            --}}
            <a href="{{ route('beranda') }}" @class(['kini' => request()->routeIs('beranda', 'layanan.*')])>
                <x-ikon nama="panel" /> Layanan
            </a>

                            @auth
                {{--
                    Tautan Panel hanya ditampilkan untuk admin dan operator.

                    PENTING: ini BUKAN penjagaan keamanan. Menyembunyikan
                    tautan cuma merapikan tampilan — alamat /panel tetap bisa
                    diketik langsung oleh siapa pun. Yang benar-benar menjaga
                    adalah RoleMiddleware di routes/web.php.

                    Keduanya perlu, dan tugasnya berbeda:
                      @if di sini  -> supaya pelanggan tidak melihat tautan
                                      yang akan menolaknya
                      middleware   -> supaya pelanggan tidak bisa masuk
                                      walaupun tahu alamatnya

                    Mengandalkan @if saja adalah kesalahan keamanan yang
                    paling sering terjadi di aplikasi web pemula.
                --}}
                @if (auth()->user()->punyaPeran(App\Models\User::ROLE_ADMIN, App\Models\User::ROLE_OPERATOR))
                    <a href="{{ route('panel.beranda') }}" @class(['kini' => request()->routeIs('panel.*')])>
                        <x-ikon nama="panel" /> Panel
                    </a>
                @endif

                <a href="#">{{-- Tahap 10 --}}<x-ikon nama="nota" /> Pesanan Saya</a>
                <a href="#">{{-- Tahap 12 --}}<x-ikon nama="konsultasi" /> Konsultasi</a>
                <a href="#">{{-- Tahap 11 --}}<x-ikon nama="lacak" /> Lacak</a>
            @endauth
        </div>

        <div class="pb-nav__kanan">
            @auth
                <a href="#" class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
                    <x-ikon nama="keranjang" />
                    {{-- Jumlah item keranjang. keranjang() mengembalikan null
                         kalau pengguna belum punya draf, jadi ?-> menjaga dari
                         "Attempt to read property on null". --}}
                    {{ auth()->user()->keranjang()?->jumlahItem() ?? 0 }}
                </a>

                <span class="pb-kecil pb-samar">{{ auth()->user()->name }}</span>

                                {{--
                    Keluar harus POST, bukan tautan biasa. Kalau <a href>,
                    siapa pun bisa memasang gambar tersembunyi mengarah ke
                    /keluar di situs lain dan melempar keluar setiap pengguna
                    PraroroBall yang kebetulan membukanya.

                    Formulirnya display:inline supaya tombolnya tetap
                    sebaris dengan elemen navigasi lainnya.
                --}}
                <form method="POST" action="{{ route('keluar') }}" style="display:inline">
                    @csrf
                    <button type="submit" class="pb-tombol pb-tombol--garis pb-tombol--kecil">
                        <x-ikon nama="keluar" /> Keluar
                    </button>
                </form>
            @endauth

            @guest
                <a href="{{ route('daftar') }}" class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
                    <x-ikon nama="daftar" /> Daftar
                </a>
                <a href="{{ route('masuk') }}" class="pb-tombol pb-tombol--utama pb-tombol--kecil">
                    <x-ikon nama="masuk" /> Masuk
                </a>
            @endguest
        </div>

    </div>
</nav>
