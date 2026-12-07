<?php

namespace App\Http\Controllers;

use App\Models\Consultation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConsultationController extends Controller
{
    public function index()
    {
        $konsultasi = Consultation::where('user_id', auth()->id())
            ->with('pesanTerakhir')
            ->terbaru()
            ->get();

        return view('konsultasi.index', [
            'konsultasi' => $konsultasi,
        ]);
    }

    public function create()
    {
        return view('konsultasi.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $konsultasi = DB::transaction(function () use ($data) {
            $konsultasi = Consultation::create([
                'user_id' => auth()->id(),
                'subject' => $data['subject'],
                'status' => Consultation::STATUS_TERBUKA,
            ]);

            $konsultasi->messages()->create([
                'user_id' => auth()->id(),
                'body' => $data['body'],
            ]);

            return $konsultasi;
        });

        return redirect()
            ->route('konsultasi.show', $konsultasi)
            ->with('berhasil', 'Konsultasi berhasil dibuat!');
    }

    public function show(Consultation $consultation)
    {
        abort_unless($consultation->user_id === auth()->id(), 403);

        $consultation->load('messages.user', 'order');

        return view('konsultasi.show', [
            'konsultasi' => $consultation,
        ]);
    }

    public function sendMessage(Request $request, Consultation $consultation)
    {
        abort_unless($consultation->user_id === auth()->id(), 403);

        if ($consultation->isSelesai()) {
            return back()->with(
                'gagal',
                'Konsultasi ini sudah selesai dan tidak menerima pesan baru.'
            );
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $consultation->messages()->create([
            'user_id' => auth()->id(),
            'body' => $data['body'],
        ]);

        return back()->with('berhasil', 'Pesan berhasil dikirim!');
    }
}
