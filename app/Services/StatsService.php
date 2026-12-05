<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Enums\SolutionStage;
use App\Models\CommunityPost;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Indicadores calculados exclusivamente a partir do banco de dados */
class StatsService
{
    public function publicIndicators(): array
    {
        $byStatus = Complaint::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'received' => (int) $byStatus->sum(),
            'forwarded' => (int) collect(ComplaintStatus::forwardedSet())->sum(fn ($s) => $byStatus[$s] ?? 0),
            'solved' => (int) ($byStatus[ComplaintStatus::Resolved->value] ?? 0),
            'awaiting' => (int) ($byStatus[ComplaintStatus::AwaitingResponse->value] ?? 0),
        ];
    }

    public function dashboard(?CarbonInterface $from, ?CarbonInterface $to): array
    {
        $base = fn () => Complaint::query()
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to->copy()->endOfDay()));

        $byStatus = $base()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $count = fn (ComplaintStatus $s) => (int) ($byStatus[$s->value] ?? 0);
        $total = (int) $byStatus->sum();

        $cards = [
            'total' => $total,
            'week' => Complaint::where('created_at', '>=', now()->startOfWeek())->count(),
            'awaiting_analysis' => $count(ComplaintStatus::Received) + $count(ComplaintStatus::InAnalysis),
            'organizing' => $count(ComplaintStatus::Organizing) + $count(ComplaintStatus::AwaitingForwarding),
            'forwarded' => $count(ComplaintStatus::Forwarded),
            'awaiting_response' => $count(ComplaintStatus::AwaitingResponse),
            'in_resolution' => $count(ComplaintStatus::InResolution),
            'resolved' => $count(ComplaintStatus::Resolved),
        ];

        $categories = ComplaintCategory::withTrashed()->pluck('name', 'id');
        $byCategory = $base()->selectRaw('complaint_category_id, COUNT(*) as total')->groupBy('complaint_category_id')->orderByDesc('total')->pluck('total', 'complaint_category_id')
            ->mapWithKeys(fn ($n, $id) => [$categories[$id] ?? '-' => (int) $n]);

        $byRegion = $base()->selectRaw('region, COUNT(*) as total')->groupBy('region')->orderByDesc('total')->limit(10)->pluck('total', 'region')->map(fn ($n) => (int) $n);

        // Série mensal (12 meses ou o período filtrado), agregada em PHP para ser portátil entre MySQL e SQLite
        $seriesFrom = ($from ?? now()->subMonths(11))->copy()->startOfMonth();
        $seriesTo = ($to ?? now())->copy()->endOfMonth();
        $rows = Complaint::whereBetween('created_at', [$seriesFrom, $seriesTo])->get(['created_at', 'status', 'resolved_at']);
        $months = [];
        for ($m = $seriesFrom->copy(); $m->lte($seriesTo); $m->addMonth()) {
            $months[$m->format('Y-m')] = ['label' => $m->translatedFormat('M/y'), 'received' => 0, 'resolved' => 0];
        }
        foreach ($rows as $r) {
            $k = $r->created_at->format('Y-m');
            if (isset($months[$k])) {
                $months[$k]['received']++;
            }
        }
        $resolved = Complaint::whereNotNull('resolved_at')->whereBetween('resolved_at', [$seriesFrom, $seriesTo])->pluck('resolved_at');
        foreach ($resolved as $date) {
            $k = Carbon::parse($date)->format('Y-m');
            if (isset($months[$k])) {
                $months[$k]['resolved']++;
            }
        }

        $closed = $count(ComplaintStatus::Resolved) + $count(ComplaintStatus::Unresolved);

        return [
            'cards' => $cards,
            'by_category' => $byCategory->all(),
            'by_region' => $byRegion->all(),
            'by_status' => collect(ComplaintStatus::cases())->mapWithKeys(fn ($s) => [$s->label() => $count($s)])->all(),
            'months' => array_values($months),
            'resolution_rate' => $total ? round($cards['resolved'] * 100 / $total, 1) : 0,
            'resolution_split' => [
                'Resolvidas' => $cards['resolved'],
                'Não resolvidas' => $count(ComplaintStatus::Unresolved),
                'Em aberto' => $total - $closed - $count(ComplaintStatus::Archived),
            ],
        ];
    }
}
