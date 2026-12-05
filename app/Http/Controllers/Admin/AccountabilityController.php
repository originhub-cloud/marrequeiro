<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ForwardingStatus;
use App\Http\Controllers\Controller;
use App\Models\ForwardingBatch;
use App\Services\AuditLogger;

/**
 * Prestação de contas: a equipe escolhe quais relatórios enviados ficam disponíveis no site
 * (destinatário, data do envio e o PDF do relatório).
 */
class AccountabilityController extends Controller
{
    public function index()
    {
        $sent = collect(ForwardingStatus::cases())->filter->wasSent()->map->value->all();

        return view('admin.accountability.index', [
            'batches' => ForwardingBatch::with(['recipient', 'report'])
                ->whereIn('status', $sent)->whereNotNull('report_id')
                ->latest('sent_at')->paginate(24),
        ]);
    }

    public function toggle(ForwardingBatch $forwarding)
    {
        if ($forwarding->public_accountability_at) {
            $forwarding->forceFill(['public_accountability_at' => null])->save();
            AuditLogger::log('accountability.unpublish', $forwarding, "Relatório de {$forwarding->number} retirado da Prestação de contas");

            return back()->with('success', 'Retirado da Prestação de contas.');
        }

        $forwarding->load('report');
        abort_unless($forwarding->canBePublic(), 422, 'Só relatórios finalizados, enviados e não restritos podem ser publicados.');

        $forwarding->forceFill(['public_accountability_at' => now()])->save();
        AuditLogger::log('accountability.publish', $forwarding, "Relatório de {$forwarding->number} publicado na Prestação de contas");

        return back()->with('success', 'Publicado na Prestação de contas.');
    }
}
