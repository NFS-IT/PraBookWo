<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemOption;
use App\Models\ServiceCategory;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\OrderWorkflowService;

class OrderController extends Controller
{
    /**
     * Menampilkan keranjang pelanggan.
     */
    public function keranjang()
    {
        $order = Order::firstOrCreate(
            [
                'user_id' => auth()->id(),
                'status' => 'draft',
            ],
            [
                'subtotal' => 0,
                'shipping_cost' => 0,
                'total' => 0,
                'dp_amount' => 0,
            ]
        );

        $order->load('items');

        return view('pesanan.keranjang', [
            'order' => $order,
        ]);
    }

/**
 * Mengirim keranjang menjadi pesanan resmi.
 */

/**
 * Mengirim keranjang menjadi pesanan resmi.
 */
public function checkout(
    Request $request,
    OrderWorkflowService $workflow
) {
    $order = Order::where('user_id', auth()->id())
        ->where('status', Order::STATUS_DRAFT)
        ->firstOrFail();

    if (! $order->items()->exists()) {
        return back()->with('gagal', 'Keranjang masih kosong!');
    }

    $data = $request->validate([
        'recipient_name' => ['required', 'string', 'max:100'],
        'recipient_phone' => ['required', 'string', 'max:20'],
        'shipping_address' => ['required', 'string', 'max:1000'],
    ]);

    DB::transaction(function () use ($order, $data, $workflow) {
        $order->update([
            'recipient_name' => $data['recipient_name'],
            'recipient_phone' => $data['recipient_phone'],
            'shipping_address' => $data['shipping_address'],
            'submitted_at' => now(),
        ]);

        $workflow->transition(
            $order,
            Order::STATUS_MENUNGGU_KONFIRMASI,
            auth()->id(),
            'Pesanan dikirim pelanggan dan menunggu konfirmasi admin.'
        );
    });

    return redirect()
        ->route('beranda')
        ->with('berhasil', 'Pesanan berhasil dikirim! Silakan tunggu konfirmasi admin.');
}


    /**
     * Menambahkan layanan ke keranjang.
     */
    public function simpanItem(
        Request $request,
        ServiceCategory $serviceCategory,
        PricingService $pricingService
    ) {
        abort_unless($serviceCategory->is_active, 404);

        $serviceCategory->load('optionGroups.optionValues');

        // Validasi dasar.
        $aturan = [
            'quantity' => [
                'required',
                'integer',
                'min:' . $serviceCategory->min_quantity,
            ],
            'opsi' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        // Validasi sesuai jenis layanan.
        if ($serviceCategory->pricing_mode === ServiceCategory::MODE_HALAMAN) {
            $aturan['pages'] = ['required', 'integer', 'min:1'];
        }

        if ($serviceCategory->pricing_mode === ServiceCategory::MODE_LUAS) {
            $aturan['width_cm'] = ['required', 'numeric', 'gt:0'];
            $aturan['height_cm'] = ['required', 'numeric', 'gt:0'];
        }

        $data = $request->validate($aturan);

        $halaman = $data['pages'] ?? null;
        $lebar = $data['width_cm'] ?? null;
        $tinggi = $data['height_cm'] ?? null;

        // Periksa pilihan setiap grup.
        $opsiTerpilih = collect();

        foreach ($serviceCategory->optionGroups as $grup) {
            $idPilihan = $request->input("opsi.{$grup->id}");

            if ($idPilihan === null || $idPilihan === '') {
                $pilihan = $grup->nilaiDefault();

                if (!$pilihan && $grup->is_required) {
                    throw ValidationException::withMessages([
                        'opsi' => "Pilihan {$grup->name} wajib diisi.",
                    ]);
                }
            } else {
                $pilihan = $grup->optionValues->firstWhere(
                    'id',
                    (int) $idPilihan
                );

                if (!$pilihan) {
                    throw ValidationException::withMessages([
                        'opsi' => "Pilihan untuk {$grup->name} tidak valid.",
                    ]);
                }
            }

            if ($pilihan) {
                $opsiTerpilih->push([
                    'grup' => $grup,
                    'nilai' => $pilihan,
                ]);
            }
        }

        // Hitung harga dari data katalog, bukan input browser.
        $hasilHarga = $pricingService->hitung(
            $serviceCategory,
            (int) $data['quantity'],
            $halaman,
            $lebar,
            $tinggi,
            $opsiTerpilih->pluck('nilai')
        );

        // Simpan item dan snapshot opsi dalam satu transaksi.
        DB::transaction(function () use (
            $data,
            $serviceCategory,
            $halaman,
            $lebar,
            $tinggi,
            $hasilHarga,
            $opsiTerpilih
        ) {
            $order = Order::firstOrCreate(
                [
                    'user_id' => auth()->id(),
                    'status' => 'draft',
                ],
                [
                    'subtotal' => 0,
                    'shipping_cost' => 0,
                    'total' => 0,
                    'dp_amount' => 0,
                ]
            );

            $item = $order->items()->create([
                'service_category_id' => $serviceCategory->id,
                'category_name' => $serviceCategory->name,
                'pricing_mode' => $serviceCategory->pricing_mode,
                'base_price' => $serviceCategory->base_price,
                'unit_label' => $serviceCategory->unit_label,
                'quantity' => $data['quantity'],
                'pages' => $halaman,
                'width_cm' => $lebar,
                'height_cm' => $tinggi,
                'unit_price' => $hasilHarga['unit_price'],
                'line_total' => $hasilHarga['line_total'],
                'notes' => $data['notes'] ?? null,
            ]);

            // Simpan salinan pilihan agar harga lama tidak berubah.
            foreach ($opsiTerpilih as $opsi) {
                $item->options()->create([
                    'option_value_id' => $opsi['nilai']->id,
                    'group_name' => $opsi['grup']->name,
                    'value_name' => $opsi['nilai']->name,
                    'modifier_type' => $opsi['nilai']->modifier_type,
                    'modifier_value' => $opsi['nilai']->modifier_value,
                ]);
            }

            // Perbarui ringkasan keranjang.
            $order->subtotal = $order->items()->sum('line_total');
            $order->total = round(
                (float) $order->subtotal + (float) $order->shipping_cost,
                2
            );

            $order->save();
        });

        return redirect()
            ->route('pesanan.keranjang')
            ->with('berhasil', 'Layanan berhasil ditambahkan ke keranjang!');
    }
}
