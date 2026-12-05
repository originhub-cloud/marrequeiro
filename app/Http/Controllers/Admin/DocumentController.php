<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentAttachment;
use App\Models\ForwardingBatch;
use App\Models\RecipientResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Download de comprovantes e documentos administrativos (armazenamento privado) */
class DocumentController extends Controller
{
    public function show(Request $request, DocumentAttachment $document)
    {
        $permission = match ($document->attachable_type) {
            (new ForwardingBatch)->getMorphClass() => 'forwardings.manage',
            (new RecipientResponse)->getMorphClass() => 'responses.manage',
            default => null,
        };
        abort_unless($permission && $request->user()->can($permission), 403);

        $disk = Storage::disk($document->disk);
        abort_unless($disk->exists($document->path), 404);

        return $disk->download($document->path, preg_replace('/[^\w.\- ]/u', '_', $document->original_name), [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
