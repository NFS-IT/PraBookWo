/* ==========================================================================
   PRARORO BALL — Skrip tampilan
   --------------------------------------------------------------------------
   Dua hal saja: angka yang berputar naik, dan partikel tinta di latar.

   Keduanya murni hiasan. Kalau berkas ini tidak dimuat, atau JavaScript
   dimatikan di peramban, halaman tetap berfungsi penuh — harga tetap
   tampil, tombol tetap jalan. Itu sengaja: perhitungan harga yang
   sebenarnya dikerjakan PricingService di server, bukan di sini.

   Tidak ada jQuery, tidak ada paket npm. Vanilla JavaScript, satu berkas.
   ========================================================================== */

(function () {
    'use strict';

    /* Sebagian orang pusing atau mual melihat animasi. Sistem operasi punya
       pengaturan untuk itu, dan kita patuhi sejak baris pertama. */
    var kurangiGerak = window.matchMedia
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ======================================================================
       1. FORMAT RUPIAH
       ----------------------------------------------------------------------
       Kembaran dari helper rupiah() di PHP. Harus menghasilkan tulisan yang
       sama persis, kalau tidak angka akan "melompat" bentuknya saat animasi
       selesai dan server mengirim nilai final.
       ====================================================================== */

    function rupiah(n) {
        return 'Rp ' + Math.round(n).toLocaleString('id-ID');
    }

    /* Tidak semua angka adalah uang. Jumlah pengguna, jumlah pesanan, dan
       jumlah halaman juga pantas dianimasikan, tapi "Rp 5 pengguna" jelas
       salah. Ini saudara tanpa awalannya. */
    function angkaPolos(n) {
        return Math.round(n).toLocaleString('id-ID');
    }

    /* ======================================================================
       2. ANGKA BERPUTAR NAIK
       ----------------------------------------------------------------------
       Dipakai begini di Blade:

           <span class="pb-harga" data-angka="2313125">Rp 2.313.125</span>

       Lalu dari mana pun:

           PraroroBall.angkaNaik(elemen, 2455125);

       Isi elemen SELALU diisi lebih dulu dengan nilai akhir oleh PHP. Jadi
       kalau JavaScript gagal dimuat, yang terlihat tetap angka yang benar —
       bukan angka 0 yang tidak pernah bergerak.
       ====================================================================== */

    function pelanDiAkhir(t) {
        /* easeOutCubic. Cepat di awal, melambat di akhir — terasa seperti
           benda yang punya massa, bukan seperti penghitung digital. */
        return 1 - Math.pow(1 - t, 3);
    }

    function angkaNaik(el, ke, opsi) {
        if (!el) return;

        opsi = opsi || {};
        var durasi = opsi.durasi || 650;

        /* Pemilih format. Uang adalah bawaannya karena itu yang paling
           sering dipakai di project ini; opsi.polos mematikan awalan Rp. */
        var tulis  = opsi.polos ? angkaPolos : rupiah;
        var dari   = typeof opsi.dari === 'number'

        el.setAttribute('data-angka', String(ke));

        /* Jalur pintas: tanpa animasi, langsung tulis nilainya. */
        if (kurangiGerak || dari === ke) {
            el.textContent = tulis(ke);
            return;
        }

        /* Batalkan animasi sebelumnya kalau pengguna mengubah angka dengan
           cepat. Tanpa ini, dua animasi berebut menulis ke elemen yang sama
           dan angkanya berkedip-kedip tidak karuan. */
        if (el._pbAnimasi) cancelAnimationFrame(el._pbAnimasi);

        var mulai = null;

        function langkah(waktu) {
            if (mulai === null) mulai = waktu;

            var t = Math.min((waktu - mulai) / durasi, 1);
            el.textContent = tulis(dari + (ke - dari) * pelanDiAkhir(t));

            if (t < 1) {
                el._pbAnimasi = requestAnimationFrame(langkah);
            } else {
                el._pbAnimasi = null;
                el.textContent = tulis(ke);   /* pastikan angka akhirnya persis */
            }
        }

        el._pbAnimasi = requestAnimationFrame(langkah);
    }

    /* ======================================================================
       3. PARTIKEL TINTA
       ----------------------------------------------------------------------
       Titik-titik kecil yang melayang naik pelan, seperti serbuk tinta.
       Digambar di <canvas> yang dibuat sendiri oleh skrip ini — tidak perlu
       satu pun elemen tambahan di HTML.

       Tiga penjagaan supaya tidak membebani laptop:
         - jumlah titik mengikuti luas layar, dibatasi 70
         - animasi berhenti total saat tab tidak terlihat
         - tidak jalan sama sekali kalau pengguna minta gerak dikurangi
       ====================================================================== */

    function partikel() {
        if (kurangiGerak) return;

        var kanvas = document.createElement('canvas');
        kanvas.id = 'pb-partikel';
        kanvas.setAttribute('aria-hidden', 'true');
        document.body.appendChild(kanvas);

        var ctx = kanvas.getContext('2d');
        var warna = ['255,92,168', '0,240,255', '188,108,255', '255,184,107'];
        var titik = [];
        var lebar, tinggi, jalan = true;

        function ukurUlang() {
            lebar  = kanvas.width  = window.innerWidth;
            tinggi = kanvas.height = window.innerHeight;

            var jumlah = Math.min(70, Math.round(lebar * tinggi / 26000));
            titik = [];

            for (var i = 0; i < jumlah; i++) {
                titik.push({
                    x: Math.random() * lebar,
                    y: Math.random() * tinggi,
                    r: Math.random() * 1.9 + 0.5,
                    naik: Math.random() * 0.26 + 0.06,   /* piksel per bingkai */
                    geser: (Math.random() - 0.5) * 0.14,
                    buram: Math.random() * 0.4 + 0.14,
                    w: warna[(Math.random() * warna.length) | 0],
                    /* fase awal acak supaya kedipannya tidak serempak */
                    fase: Math.random() * Math.PI * 2
                });
            }
        }

        function gambar() {
            if (!jalan) return;

            ctx.clearRect(0, 0, lebar, tinggi);

            for (var i = 0; i < titik.length; i++) {
                var p = titik[i];

                p.y -= p.naik;
                p.x += p.geser;
                p.fase += 0.015;

                /* Keluar dari atas layar, lahir lagi dari bawah. */
                if (p.y < -6) {
                    p.y = tinggi + 6;
                    p.x = Math.random() * lebar;
                }
                if (p.x < -6) p.x = lebar + 6;
                if (p.x > lebar + 6) p.x = -6;

                var kedip = 0.68 + 0.32 * Math.sin(p.fase);

                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fillStyle = 'rgba(' + p.w + ',' + (p.buram * kedip).toFixed(3) + ')';
                ctx.fill();
            }

            requestAnimationFrame(gambar);
        }

        /* Tab disembunyikan: hentikan gambar sama sekali. Tanpa ini, kipas
           laptop tetap berputar untuk menggambar sesuatu yang tidak dilihat
           siapa pun. */
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                jalan = false;
            } else if (!jalan) {
                jalan = true;
                requestAnimationFrame(gambar);
            }
        });

        var jeda;
        window.addEventListener('resize', function () {
            clearTimeout(jeda);
            jeda = setTimeout(ukurUlang, 180);
        });

        ukurUlang();
        requestAnimationFrame(gambar);
    }

    /* ======================================================================
       4. PENYALAAN
       ====================================================================== */

    function mulai() {
        partikel();

        /* Semua elemen ber-data-angka dianimasikan sekali saat halaman dibuka,
           naik dari nol. Nilai akhirnya sudah ditulis PHP, jadi ini cuma
           memainkan perjalanannya. */
        var daftar = document.querySelectorAll('[data-angka]');
        for (var i = 0; i < daftar.length; i++) {
            angkaNaik(daftar[i], parseFloat(daftar[i].getAttribute('data-angka')) || 0, {
                dari:   0,
                durasi: 900,
                /* Cukup tulis data-polos di elemennya untuk mematikan "Rp".
                   Tanpa nilai — kehadiran atributnya saja yang dibaca. */
                polos:  daftar[i].hasAttribute('data-polos')
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mulai);
    } else {
        mulai();
    }

    /* Satu-satunya nama yang ditaruh di window. */
    window.PraroroBall = { angkaNaik: angkaNaik, rupiah: rupiah, angkaPolos: angkaPolos };
})();
