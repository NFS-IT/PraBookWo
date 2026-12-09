{{--
    Komponen: pita empat tahap produksi
    ==========================================================================

    Dipakai begini:

        <x-tahap-produksi :tahap="$order->productionStages" />
        <x-tahap-produksi :tahap="$order->productionStages" ringkas />

    Dibuat komponen karena pita yang sama muncul di LIMA halaman: papan kerja
    produksi, detail produksi, daftar pesanan pelanggan, halaman pesanan, dan
    halaman peninjauan return. Menuliskannya lima kali berarti perbaikan
    tampilan harus dikerjakan lima kali, dan satu yang terlewat jadi tidak
    konsisten.

    Mode "ringkas" memakai titik berwarna saja tanpa nama tahap, untuk dipakai
    di dalam kartu atau baris tabel yang sempit.

    CATATAN: komponen ini TIDAK membaca database sendiri. Koleksi tahapnya
    dioper dari luar, yang sudah di-eager load oleh controller. Komponen Blade
    yang memanggil relasi sendiri adalah salah satu sumber N+1 yang paling
    sulit dilacak, karena query-nya tidak terlihat di controller mana pun.
--}}

@props([
    'tahap'   => null,
    'ringkas' => false,
])

@php
    use App\Models\ProductionStage;

    // Penjagaan kalau relasinya belum dimuat atau null.
    $daftar  = collect($tahap ?? []);

    $selesai = $daftar->where('status', ProductionStage::STATUS_SELESAI)->count();
    $total   = $daftar->count();
    $persen  = $total > 0 ? (int) round($selesai / $total * 100) : 0;
@endphp

@if ($total === 0)
    <span class="pb-lencana pb-lencana--abu">Tahap produksi belum dibuat</span>
@elseif ($ringkas)

    {{-- Versi sempit: empat titik + angka kemajuan. --}}
    <span class="pb-baris" style="gap:6px">
        @foreach ($daftar as $t)
            <span title="{{ $t->labelTahap() }} — {{ $t->labelStatus() }}"
                  style="width:10px; height:10px; border-radius:999px; display:inline-block;
                         background: {{ match ($t->status) {
                             ProductionStage::STATUS_SELESAI  => 'var(--pb-cyan)',
                             ProductionStage::STATUS_BERJALAN => 'var(--pb-ungu)',
                             default                          => 'var(--pb-garis-kuat)',
                         } }}"></span>
        @endforeach
        <span class="pb-kecil pb-samar pb-angka">{{ $selesai }}/{{ $total }}</span>
    </span>

@else

    {{-- Versi lengkap: nama tahap, operator, dan garis kemajuan. --}}
    <div>
        <div class="pb-baris pb-baris--rata" style="margin-bottom:8px">
            <span class="pb-label">Kemajuan produksi</span>
            <span class="pb-kecil pb-angka pb-samar">
                {{ $selesai }} dari {{ $total }} tahap &middot; {{ $persen }}%
            </span>
        </div>

        {{-- Garis kemajuan. Dibuat dari dua div, bukan <progress>, supaya
             warnanya bisa mengikuti token tema. --}}
        <div style="height:6px; border-radius:999px; background:var(--pb-lapis-0); overflow:hidden; margin-bottom:12px">
            <div style="height:100%; width:{{ $persen }}%; background:var(--pb-cyan);
                        transition: width var(--pb-masuk)"></div>
        </div>

        <div class="pb-baris" style="gap:8px">
            @foreach ($daftar as $t)
                <span class="pb-lencana pb-lencana--{{ $t->warnaStatus() }}">
                    {{ $t->labelTahap() }}
                    @if ($t->relationLoaded('operator') && $t->operator)
                        &middot; {{ $t->operator->name }}
                    @endif
                </span>
            @endforeach
        </div>
    </div>

@endif
