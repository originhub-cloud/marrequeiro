<?php

namespace App\Http\Controllers;

use App\Models\ComplaintAttachment;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Entrega de evidências privadas. Acesso permitido somente a:
 * - equipe com permissão sobre a reclamação (incluindo reclamações sensíveis)
 * - morador dono da reclamação (conta vinculada)
 * - visitante que validou protocolo + código de acesso nesta sessão
 */
class AttachmentController extends Controller
{
    public function show(Request $request, ComplaintAttachment $attachment)
    {
        $complaint = $attachment->complaint;
        abort_unless($complaint, 404);

        $user = $request->user();
        $isStaff = $user && $user->can('view', $complaint);
        $allowed = $isStaff
            || ($user && $user->can('viewOwn', $complaint))
            || TrackingController::hasAccess($request, $complaint->id);

        abort_unless($allowed, 403, 'Você não tem permissão para acessar este arquivo.');

        $disk = Storage::disk($attachment->disk);
        abort_unless($disk->exists($attachment->path), 404);

        if ($isStaff && $complaint->is_sensitive) {
            AuditLogger::log('attachment.view', $complaint, "Evidência acessada ({$complaint->protocol}): {$attachment->original_name}");
        }

        $inline = in_array($attachment->type, ['image', 'video', 'audio'], true) && ! $request->boolean('download');
        $filename = preg_replace('/[^\w.\- ]/u', '_', $attachment->original_name);

        return $disk->response($attachment->path, $filename, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'",
            'Cache-Control' => 'private, no-store',
        ], $inline ? 'inline' : 'attachment');
    }
}
