@extends('layouts.app')

@section('judul', 'Pengajuan Return')

@section('isi')

{{--
    DAFTAR RETURN — Tahap 16
    ==========================================================================

    Tiga kelompok, urut menurut siapa yang sedang menunggu:

      1. Perlu ditinjau   -> pelanggan menunggu jawaban      (paling atas)
      2. Sedang ditangani -> sudah diputuskan, belum beres
      3. Riwayat          -> selesai atau ditolak

    Kelompok kedua yang paling mudah terlupakan kalau tidak ditampilkan.
    Return yang disetujui dengan refund akan diam di database sampai ada yang
    ingat mentransfer uangnya — dan tidak ada apa pun yang mengingatkan kalau
    daftarnya tidak kelihatan.
--}}

<div class="pb-baris pb-baris--rata">
    <div>
        <h1 style="margin-bottom:4px">Pengajuan Return</h1>
        <p class="pb-timpa" style="margin:0">
            Dua keputusan yang bisa diambil: cetak ulang atau pengembalian dana.
        </p>
    </div>
    <span class="pb-lencana pb-lencana--{{ $perluDitinjau->isEmpty() ? 'cyan' : 'peach' }}">
        <x-ikon nama="balik" /> {{ $perluDitinjau->count() }} perlu ditinjau
    </span>
</div>

{{-- ====================================================================
     1. Perlu ditinjau
     ==================================================================== --}}
<div class="pb-bagian" style="margin-top:32px">
    <h2>Perlu Ditinjau</h2>

    @forelse ($perluDitinjau as $retur)
        <div class="pb-kartu" style="margin-bottom:16px; border-left:3px solid var(--pb-peach)">
            <div class="pb-baris pb-baris--rata">
                <div>
                    <p style="margin:0 0 2px; font-weight:600">{{ $retur->labelAlasan() }}</p>
                    <p class="pb-kecil pb-samar" style="margin:0">
                        <span class="pb-angka">{{ $retur->order->order_code }}</span> &middot;
                        {{ $retur->user->name }} &middot;
                        diajukan {{ waktu_id($retur->created_at) }}
                    </p>
                </div>
                <a href="{{ route('panel.retur.tinjau', $retur) }}"
                   class="pb-tombol pb-tombol--utama pb-tombol--kecil">
                    <x-ikon nama="lacak" /> Tinjau
                </a>
            </div>

            <div class="pb-kartu__kaki">
                {{-- Str::limit memotong penjelasan panjang, supaya satu
                     pengajuan bertele-tele tidak mendorong pengajuan lain
                     keluar dari layar. Teks utuhnya ada di halaman tinjau. --}}
                <p class="pb-kecil" style="margin:0">
                    {{ Str::limit($retur->description, 220) }}
                </p>
                @if ($retur->photo_path)
                    <p class="pb-kecil" style="margin:8px 0 0">
                        <x-ikon nama="unggah" /> Pengajuan ini menyertakan foto bukti
                    </p>
                @endif
            </div>
        </div>
    @empty
        <div class="pb-kartu">
            <p class="pb-samar" style="margin:0">
                Tidak ada pengajuan yang menunggu peninjauan.
            </p>
        </div>
    @endforelse
</div>

{{-- ====================================================================
     2. Sedang ditangani
     ==================================================================== --}}
@if ($ditangani->isNotEmpty())
    <div class="pb-bagian">
        <h2>Sedang Ditangani</h2>
        <p class="pb-kecil pb-samar">
            Sudah disetujui, penanganannya belum ditutup. Tandai selesai setelah
            uangnya ditransfer, atau setelah kiriman penggantinya diterima.
        </p>

        <div class="pb-kartu">
            <table class="pb-tabel">
                <thead>
                    <tr>
                        <th>Pesanan</th>
                        <th>Alasan</th>
                        <th>Keputusan</th>
                        <th class="kanan">Nominal</th>
                        <th class="kanan">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($ditangani as $retur)
                        <tr>
                            <td>
                                <a href="{{ route('panel.retur.tinjau', $retur) }}" class="pb-angka">
                                    {{ $retur->order->order_code }}
                                </a>
                                <p class="pb-kecil pb-samar" style="margin:2px 0 0">
                                    {{ $retur->order->user->name }}
                                </p>
                            </td>
                            <td class="pb-kecil">{{ $retur->labelAlasan() }}</td>
                            <td>
                                <span class="pb-lencana pb-lencana--ungu">
                                    {{ $retur->labelKeputusan() }}
                                </span>
                            </td>
                            <td class="kanan">
                                {{ $retur->refund_amount ? rupiah($retur->refund_amount) : '—' }}
                            </td>
                            <td class="kanan">
                                <form method="POST" action="{{ route('panel.retur.selesai', $retur) }}">
                                    @csrf
                                    <button type="submit" class="pb-tombol pb-tombol--garis pb-tombol--kecil">
                                        <x-ikon nama="cek" /> Tandai Selesai
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- ====================================================================
     3. Rekap per alasan
     ====================================================================

     Inilah gunanya kolom reason dibuat pilihan tetap dan bukan isian bebas.
     "Cacat cetak naik tiga kali bulan ini" adalah angka yang bisa dipakai
     memperbaiki proses produksi. Dengan isian bebas, pertanyaan itu tidak
     bisa dijawab query apa pun — "cacat", "cetaknya jelek", dan "hasilnya
     buram" akan terhitung sebagai tiga hal berbeda.
     ==================================================================== --}}
@if ($perAlasan->isNotEmpty())
    <div class="pb-bagian">
        <h2>Rekap Alasan Return</h2>

        <div class="pb-kartu">
            <table class="pb-tabel">
                <thead>
                    <tr>
                        <th>Alasan</th>
                        <th class="kanan">Jumlah pengajuan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (App\Models\OrderReturn::REASON_LABEL as $kode => $label)
                        <tr>
                            <td>{{ $label }}</td>
                            <td class="kanan pb-angka">{{ angka($perAlasan[$kode] ?? 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="pb-kecil pb-samar" style="margin:16px 0 0">
                Sepanjang riwayat, semua status. Angka ini yang dipakai menilai mutu
                produksi dan pengemasan.
            </p>
        </div>
    </div>
@endif

{{-- ====================================================================
     4. Riwayat
     ==================================================================== --}}
@if ($riwayat->isNotEmpty())
    <div class="pb-bagian">
        <h2>Riwayat</h2>
        <p class="pb-kecil pb-samar">Tiga puluh penanganan terakhir.</p>

        <div class="pb-kartu">
            <table class="pb-tabel">
                <thead>
                    <tr>
                        <th>Pesanan</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Keputusan</th>
                        <th>Ditangani</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($riwayat as $retur)
                        <tr>
                            <td>
                                <a href="{{ route('panel.retur.tinjau', $retur) }}" class="pb-angka">
                                    {{ $retur->order->order_code }}
                                </a>
                            </td>
                            <td class="pb-kecil">{{ $retur->labelAlasan() }}</td>
                            <td>
                                <span class="pb-lencana pb-lencana--{{ $retur->warnaStatus() }}">
                                    {{ $retur->labelStatus() }}
                                </span>
                            </td>
                            <td class="pb-kecil">
                                {{ $retur->labelKeputusan() ?? '—' }}
                                @if ($retur->refund_amount)
                                    <br><span class="pb-angka pb-samar">{{ rupiah($retur->refund_amount) }}</span>
                                @endif
                            </td>
                            <td class="pb-kecil pb-samar">
                                {{ waktu_id($retur->handled_at) }}
                                @if ($retur->handledBy)
                                    <br>{{ $retur->handledBy->name }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@endsection
