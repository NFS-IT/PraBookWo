<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ConsultationController extends Controller
{
    /**
     * Daftar seluruh konsultasi.
     */
    public function index(): View
    {
        $konsultasi = Consultation::with(['user', 'pesanTerakhir'])
            ->terbaru()
            ->paginate(15);

        return view('admin.konsultasi.index', [
            'konsultasi' => $konsultasi,
        ]);
    }

    /**
     * Detail percakapan.
     */
    public function show(Consultation $consultation): View
    {
        $consultation->load([
            'user',
            'order',
            'messages.user',
        ]);

        return view('admin.konsultasi.show', [
            'konsultasi' => $consultation,
        ]);
    }

    /**
     * Admin/operator membalas konsultasi.
     */
    public function sendMessage(
        Request $request,
        Consultation $consultation
    ): RedirectResponse {
        if ($consultation->isSelesai()) {
            return back()->with(
                'gagal',
                'Konsultasi ini sudah selesai.'
            );
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $consultation->messages()->create([
            'user_id' => auth()->id(),
            'body' => $data['body'],
        ]);

        return back()->with(
            'berhasil',
            'Balasan berhasil dikirim!'
        );
    }

    /**
     * Menutup konsultasi.
     */
    public function selesai(
        Consultation $consultation
    ): RedirectResponse {
        if (!$consultation->isSelesai()) {
            $consultation->update([
                'status' => Consultation::STATUS_SELESAI,
            ]);
        }

        return back()->with(
            'berhasil',
            'Konsultasi berhasil diselesaikan.'
        );
    }
}
