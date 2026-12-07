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

                <a href="{{ route('pesanan.index') }}"
                   @class(['kini' => request()->routeIs('pesanan.*')])>
                    <x-ikon nama="nota" /> Pesanan Saya
                </a>

                <a href="#">
                    <x-ikon nama="konsultasi" /> Konsultasi
                </a>

                <a href="#">
                    <x-ikon nama="lacak" /> Lacak
                </a>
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
