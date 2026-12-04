<?php

namespace App\Http\Controllers;

use App\Models\ServiceCategory;
use Illuminate\View\View;

/**
 * Halaman depan dan katalog layanan.
 *
 * Controller ini sengaja tipis. Tugasnya cuma tiga: mengambil data yang
 * dibutuhkan halaman, menyiapkannya seperlunya, lalu menyerahkannya ke view.
 * Tidak ada satu pun perhitungan harga di sini — itu tugas PricingService
 * nanti di Tahap 8.
 */
class HomeController extends Controller
{
    /**
     * Beranda: hero, katalog lima layanan, dan alur tujuh tahap.
     */
    public function index(): View
    {
        /*
         * aktif() dan urut() adalah scope dari Model ServiceCategory.
         * Keduanya ditulis sekali di model, dipakai di mana-mana — jadi
         * definisi "layanan yang boleh tampil" cuma ada di satu tempat.
         *
         * with('optionGroups.optionValues') memuat seluruh pohon katalog
         * dalam TIGA query, bukan satu per kategori. Tanpa itu, kartu yang
         * menampilkan jumlah opsi akan menembak query sendiri-sendiri:
         * 1 untuk kategori + 5 untuk grup + 13 untuk nilai = 19 query.
         *
         * Buktikan sendiri nanti dengan DB::enableQueryLog().
         */
        $kategori = ServiceCategory::query()
            ->aktif()
            ->urut()
            ->with('optionGroups.optionValues')
            ->get();

        return view('beranda', compact('kategori'));
    }

    /**
     * Detail satu layanan: seluruh grup opsi beserta efeknya ke harga.
     *
     * Perhatikan parameternya: ServiceCategory $serviceCategory, bukan
     * string $slug. Laravel sudah mencarikan barisnya lewat route model
     * binding, jadi method ini menerima model yang siap pakai. Kalau
     * slug-nya tidak ada di database, Laravel memberi 404 sebelum method
     * ini dipanggil sama sekali.
     */
    public function detail(ServiceCategory $serviceCategory): View
    {
        /*
         * Route model binding TIDAK memeriksa is_active — dia cuma mencocokkan
         * slug. Jadi kategori yang sudah dinonaktifkan admin masih bisa dibuka
         * kalau seseorang menyimpan tautannya.
         *
         * abort_unless() menutup celah itu: kalau syaratnya tidak terpenuhi,
         * hentikan dengan 404. Bentuk singkat dari
         * if (! $syarat) { abort(404); }
         */
        abort_unless($serviceCategory->is_active, 404);

        $serviceCategory->load('optionGroups.optionValues');

        return view('layanan.detail', ['kategori' => $serviceCategory]);
    }
}
