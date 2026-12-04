<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Penjaga halaman berdasarkan peran.
 *
 * APA ITU MIDDLEWARE
 *
 * Bayangkan permintaan HTTP sebagai orang yang berjalan menuju sebuah ruangan.
 * Middleware adalah petugas yang berdiri di pintu. Dia boleh:
 *   - mempersilakan masuk        -> return $next($request)
 *   - menolak                    -> abort(403)
 *   - mengarahkan ke tempat lain -> return redirect(...)
 *
 * Yang membuatnya berguna: controller di dalam ruangan TIDAK PERLU TAHU
 * soal pemeriksaan ini sama sekali. DashboardController nanti cuma berisi
 * "ambil data, tampilkan" — tidak ada satu pun if soal peran di dalamnya.
 *
 * Bandingkan dengan menulis pemeriksaan di setiap controller:
 *
 *     if (! auth()->user()->isAdmin()) abort(403);   // di method 1
 *     if (! auth()->user()->isAdmin()) abort(403);   // di method 2
 *     if (! auth()->user()->isAdmin()) abort(403);   // di method 3 ...
 *
 * Satu method yang lupa ditulis = satu lubang. Dengan middleware, penjagaan
 * dipasang sekali di routes/web.php untuk seluruh kelompok rute.
 */
class RoleMiddleware
{
    /**
     * @param  string  ...$peran  Peran yang diizinkan.
     *
     * Parameter variadic inilah yang membuat sintaks 'role:admin,operator'
     * bekerja. Laravel memecah teks sesudah titik dua pada setiap koma,
     * lalu mengirimkan potongannya sebagai argumen ketiga, keempat, dan
     * seterusnya. Jadi 'role:admin,operator' sampai di sini sebagai
     * $peran = ['admin', 'operator'].
     */
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = $request->user();

        /*
         * Tamu diarahkan ke halaman masuk, bukan ditolak 403.
         *
         * Orang yang belum masuk belum tentu tidak berhak — dia cuma belum
         * membuktikan dirinya. 403 untuk dia adalah jalan buntu; /masuk
         * adalah jalan keluar.
         *
         * redirect()->guest() berbeda dari redirect() biasa: dia MENYIMPAN
         * alamat yang sedang dituju ke dalam sesi sebelum melempar. Alamat
         * itulah yang dibaca intended() di LoginController, sehingga setelah
         * berhasil masuk pengguna mendarat di /panel — bukan di beranda.
         *
         * Kalau rutenya juga memakai middleware 'auth', blok ini tidak
         * pernah tercapai karena 'auth' sudah menangani lebih dulu. Tetap
         * ditulis supaya middleware ini aman dipakai sendirian — penjaga
         * yang mengandaikan ada penjaga lain di depannya bukan penjaga.
         */
        if (! $user) {
            return redirect()->guest(route('masuk'));
        }

        /*
         * punyaPeran() sudah ada di Model User sejak Tahap 2.
         *
         * Operator ... (spread) membongkar array $peran menjadi argumen
         * terpisah: punyaPeran('admin', 'operator'). Kebalikan persis dari
         * ... pada parameter di atas yang mengumpulkannya.
         *
         * Pemeriksaannya ada di Model, bukan di sini. Middleware cuma
         * bertanya; User yang tahu jawabannya. Kalau suatu saat aturan
         * peran berubah, satu berkas yang disunting.
         */
        if (! $user->punyaPeran(...$peran)) {
            abort(403, 'Halaman ini hanya untuk ' . implode(' atau ', $peran) . '.');
        }

        /*
         * Lolos. Teruskan ke penjaga berikutnya, atau ke controller kalau
         * ini penjaga terakhir. Nilai yang dikembalikan $next() adalah
         * Response yang sudah jadi — itu sebabnya tipe kembaliannya Response.
         */
        return $next($request);
    }
}
