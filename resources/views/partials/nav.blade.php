<nav class="pb-nav">
    <div class="pb-wadah pb-nav__isi">

        <a href="{{ route('beranda') }}" class="pb-nav__merek">
            Praroro<b>Ball</b>
        </a>

        <div class="pb-nav__tautan">

            <a href="{{ route('beranda') }}"
               @class(['kini' => request()->routeIs('beranda', 'layanan.*')])>
                <x-ikon nama="panel" /> Layanan
            </a>

            @auth
                @if (auth()->user()->punyaPeran(App\Models\User::ROLE_ADMIN, App\Models\User::ROLE_OPERATOR))
                    <a href="{{ route('panel.beranda') }}"
                       @class(['kini' => request()->routeIs('panel.beranda')])>
                        <x-ikon nama="panel" /> Panel
                    </a>
                @endif

                @if (auth()->user()->punyaPeran(App\Models\User::ROLE_ADMIN))
                    <a href="{{ route('panel.pesanan.index') }}"
                       @class(['kini' => request()->routeIs('panel.pesanan.*')])>
                        <x-ikon nama="nota" /> Pesanan Masuk
                    </a>
                @endif

                {{--
                    Papan kerja produksi: admin DAN operator — Tahap 14.

                    Ini tautan terpenting bagi operator, satu-satunya halaman
                    yang dia pakai sehari-hari, jadi ditaruh di navigasi utama
                    dan bukan disembunyikan di dalam panel.
                --}}
                @if (auth()->user()->punyaPeran(App\Models\User::ROLE_ADMIN, App\Models\User::ROLE_OPERATOR))
                    <a href="{{ route('panel.produksi.index') }}"
                       @class(['kini' => request()->routeIs('panel.produksi.*')])>
                        <x-ikon nama="produksi" /> Produksi
                    </a>
                @endif

                {{--
                    Pengiriman dan return: admin saja — Tahap 15 dan 16.

                    Rutenya dijaga 'role:admin' di routes/web.php. @if di sini
                    cuma supaya operator tidak melihat tautan yang akan
                    menolaknya — bukan penjagaan keamanan.
                --}}
                @if (auth()->user()->punyaPeran(App\Models\User::ROLE_ADMIN))
                    <a href="{{ route('panel.pengiriman.index') }}"
                       @class(['kini' => request()->routeIs('panel.pengiriman.*')])>
                        <x-ikon nama="kirim" /> Pengiriman
                    </a>

                    <a href="{{ route('panel.retur.index') }}"
                       @class(['kini' => request()->routeIs('panel.retur.*')])>
                        <x-ikon nama="balik" /> Return
                    </a>
                @endif

                <a href="{{ route('pesanan.index') }}"
                   @class(['kini' => request()->routeIs('pesanan.*')])>
                    <x-ikon nama="nota" /> Pesanan Saya
                </a>

                {{-- Dulu href="#". Rutenya sudah ada sejak Tahap 12, cuma
                     belum pernah disambungkan ke navigasi. --}}
                @if (auth()->user()->punyaPeran(App\Models\User::ROLE_ADMIN, App\Models\User::ROLE_OPERATOR))
    <a href="{{ route('panel.konsultasi.index') }}"
       @class(['kini' => request()->routeIs('panel.konsultasi.*')])>
        <x-ikon nama="konsultasi" /> Konsultasi Pelanggan
    </a>
@else
    <a href="{{ route('konsultasi.index') }}"
       @class(['kini' => request()->routeIs('konsultasi.*')])>
        <x-ikon nama="konsultasi" /> Konsultasi
    </a>
@endif
            @endauth

        </div>

        <div class="pb-nav__kanan">

            @auth
                <a href="{{ route('pesanan.keranjang') }}"
                   class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
                    <x-ikon nama="keranjang" />
                    {{ auth()->user()->keranjang()?->jumlahItem() ?? 0 }}
                </a>

                <span class="pb-kecil pb-samar">
                    {{ auth()->user()->name }}
                </span>

                <form method="POST"
                      action="{{ route('keluar') }}"
                      style="display:inline">
                    @csrf

                    <button type="submit"
                            class="pb-tombol pb-tombol--garis pb-tombol--kecil">
                        <x-ikon nama="keluar" /> Keluar
                    </button>
                </form>
            @endauth

            @guest
                <a href="{{ route('daftar') }}"
                   class="pb-tombol pb-tombol--kedua pb-tombol--kecil">
                    <x-ikon nama="daftar" /> Daftar
                </a>

                <a href="{{ route('masuk') }}"
                   class="pb-tombol pb-tombol--utama pb-tombol--kecil">
                    <x-ikon nama="masuk" /> Masuk
                </a>
            @endguest

        </div>
    </div>
</nav>
