<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreComplaintRequest;
use App\Models\ComplaintCategory;
use App\Services\ComplaintService;
use App\Services\UploadService;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    public function create(Request $request)
    {
        $categories = ComplaintCategory::active()->ordered()->get();

        $preselected = $request->query('categoria')
            ? $categories->firstWhere('slug', $request->query('categoria'))?->id
            : null;

        $uploadRules = collect(config('voz.uploads.types'))->map(fn ($def) => [
            'label' => $def['label'],
            'max_kb' => $def['max_kb'],
            'mimes' => array_keys($def['mimes']),
            'extensions' => array_values(array_unique(array_values($def['mimes']))),
        ]);

        return view('complaints.create', [
            'categories' => $categories,
            'preselected' => $preselected,
            'uploadRules' => $uploadRules,
            'accept' => collect(UploadService::allowedExtensions())->map(fn ($e) => '.'.$e)
                ->merge(collect(config('voz.uploads.types'))->flatMap(fn ($d) => array_keys($d['mimes'])))->unique()->implode(','),
        ]);
    }

    public function store(StoreComplaintRequest $request, ComplaintService $service)
    {
        $result = $service->create(
            $request->validated(),
            $request->file('attachments', []),
            $request->user(),
            $request->ip(),
        );

        // Comprovante exibido na tela de sucesso
        $request->session()->flash('complaint_receipt', [
            'protocol' => $result['complaint']->protocol,
            'anonymous' => $result['complaint']->is_anonymous,
            'created_at' => $result['complaint']->created_at->format('d/m/Y H:i'),
            'title' => $result['complaint']->title,
        ]);
        // Quem registrou vê os detalhes completos neste aparelho
        TrackingController::remember($request, $result['complaint']->id);
        $request->session()->put('tracking.current', $result['complaint']->id);

        $redirect = route('complaints.success');

        return $request->expectsJson()
            ? response()->json(['redirect' => $redirect, 'protocol' => $result['complaint']->protocol], 201)
            : redirect($redirect);
    }

    public function success(Request $request)
    {
        $receipt = $request->session()->get('complaint_receipt');
        if (! $receipt) {
            return redirect()->route('tracking.index')->with('info', 'Use seu protocolo e código de acesso para acompanhar sua reclamação.');
        }

        return view('complaints.success', ['receipt' => $receipt]);
    }
}
