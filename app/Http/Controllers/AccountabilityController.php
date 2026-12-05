<?php

namespace App\Http\Controllers;

use App\Models\ForwardingBatch;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Página pública "Prestação de contas": relatórios enviados aos responsáveis, para download */
class AccountabilityController extends Controller
{
    public function index()
    {
        return view('accountability.index', [
            'batches' => ForwardingBatch::publicAccountability()->with(['recipient', 'report'])
                ->latest('sent_at')->paginate(5),
        ]);
    }

    public function download(ForwardingBatch $forwarding)
    {
        // Só o que a equipe publicou; relatórios restritos (com identificação) nunca são servidos aqui
        $forwarding = ForwardingBatch::publicAccountability()->with(['recipient', 'report'])->findOrFail($forwarding->id);
        $disk = Storage::disk(config('voz.private_disk'));
        abort_unless($disk->exists($forwarding->report->file_path), 404);

        $name = 'relatorio-'.Str::slug($forwarding->recipient->name).'-'.$forwarding->sent_at->format('Y-m-d').'.pdf';

        return $disk->download($forwarding->report->file_path, $name, ['Cache-Control' => 'public, max-age=300']);
    }
}
