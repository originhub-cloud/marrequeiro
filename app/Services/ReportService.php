<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Enums\Priority;
use App\Enums\ReportStatus;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\Recipient;
use App\Models\Report;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReportService
{
    /**
     * Cria um relatório em rascunho para revisão da equipe.
     *
     * Reclamações sensíveis entram por padrão (ex.: Segurança é assunto do órgão competente), mas sem
     * evidências marcadas, a equipe decide na revisão. Use exclude_sensitive para deixá-las de fora.
     *
     * @param  array{period_start:string|CarbonInterface, period_end:string|CarbonInterface, category_ids?:int[], recipient_id?:int|null, complaint_ids?:int[], type?:string, title?:string, exclude_sensitive?:bool}  $params
     */
    public function createDraft(array $params, ?int $userId = null): Report
    {
        $start = Carbon::parse($params['period_start'])->startOfDay();
        $end = Carbon::parse($params['period_end'])->endOfDay();
        $recipient = ! empty($params['recipient_id']) ? Recipient::with('categories')->find($params['recipient_id']) : null;

        $categoryIds = array_values(array_filter(array_map('intval', $params['category_ids'] ?? [])));
        // Relatório por órgão: somente demandas da competência do destinatário
        if ($recipient && ! $categoryIds && $recipient->categories->isNotEmpty()) {
            $categoryIds = $recipient->categories->pluck('id')->all();
        }

        $complaintIds = array_values(array_filter(array_map('intval', $params['complaint_ids'] ?? [])));

        return DB::transaction(function () use ($params, $start, $end, $recipient, $categoryIds, $complaintIds, $userId) {
            $report = new Report([
                'type' => $params['type'] ?? 'manual',
                'title' => $params['title'] ?? $this->defaultTitle($params['type'] ?? 'manual', $start, $end, $recipient),
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'recipient_id' => $recipient?->id,
                'category_ids' => $categoryIds ?: null,
                'status' => ReportStatus::Draft,
                'generated_by' => $userId,
            ]);
            $report->number = CodeGenerator::sequential('reports', 'number', 'REL');
            $report->save();

            $query = Complaint::query();
            if ($complaintIds) {
                // Seleção específica feita pela equipe
                $query->whereIn('id', $complaintIds);
            } else {
                $query->whereBetween('created_at', [$start, $end])
                    ->where('status', '!=', ComplaintStatus::Archived->value);
                if (! empty($params['exclude_sensitive'])) {
                    $query->where('is_sensitive', false);
                }
                if ($categoryIds) {
                    $query->whereIn('complaint_category_id', $categoryIds);
                }
            }
            // Evidências de reclamações sensíveis começam desmarcadas
            $report->complaints()->sync($query->pluck('is_sensitive', 'id')->map(fn ($sensitive) => ['include_evidence' => ! $sensitive])->all());

            $this->refreshStats($report);
            $report->executive_summary = $this->suggestSummary($report);
            $report->conclusion = $this->suggestConclusion($report);
            $report->expected_actions = 'Solicitamos a análise das demandas relacionadas neste relatório, a indicação dos responsáveis e prazos para as providências cabíveis, e o retorno à comunidade por meio da equipe '.config('voz.name').'.';
            $report->save();

            AuditLogger::log('report.create', $report, "Relatório {$report->number} gerado (rascunho)");

            return $report;
        });
    }

    protected function defaultTitle(string $type, CarbonInterface $start, CarbonInterface $end, ?Recipient $recipient): string
    {
        $base = $type === 'weekly' ? 'Relatório semanal de demandas' : 'Relatório de demandas';

        return $base.': '.$start->format('d/m').' a '.$end->format('d/m/Y').($recipient ? ' · '.$recipient->name : '');
    }

    /** Recalcula as estatísticas a partir das reclamações incluídas (dados reais) */
    public function refreshStats(Report $report): array
    {
        $complaints = $report->complaints()->with('category')->get();

        $byCategory = $complaints->groupBy(fn ($c) => $c->category?->name ?? 'Sem categoria')->map->count()->sortDesc();
        // Local é opcional: só entram no agrupamento as reclamações com região informada
        $byRegion = $complaints->filter(fn ($c) => filled($c->region))->groupBy('region')->map->count()->sortDesc();
        $byStatus = $complaints->groupBy(fn ($c) => $c->status->label())->map->count()->sortDesc();

        // Problemas recorrentes: mesma categoria + mesma região com 2 ou mais relatos, ou frequência recorrente/permanente
        $recurring = $complaints->groupBy(fn ($c) => collect([$c->category?->name ?? 'Sem categoria', $c->region])->filter()->implode(' · '))
            ->map->count()->filter(fn ($n) => $n >= 2)->sortDesc();

        $stats = [
            'total' => $complaints->count(),
            'by_category' => $byCategory->all(),
            'by_region' => $byRegion->all(),
            'by_status' => $byStatus->all(),
            'recurring' => $recurring->all(),
            'recurring_frequency' => $complaints->filter(fn ($c) => in_array($c->frequency?->value, ['recurring', 'permanent'], true))->count(),
            'priority' => $complaints->filter(fn ($c) => in_array($c->priority, [Priority::High, Priority::Urgent], true))->pluck('protocol')->values()->all(),
            'unresolved' => $complaints->filter(fn ($c) => $c->status->isOpen())->count(),
        ];

        $report->stats = $stats;
        $report->save();

        return $stats;
    }

    public function suggestSummary(Report $report): string
    {
        $s = $report->stats ?? [];
        if (($s['total'] ?? 0) === 0) {
            return 'Não foram registradas reclamações no período e nos critérios selecionados.';
        }
        $top = collect($s['by_category'])->take(3)->map(fn ($n, $cat) => "{$cat} ({$n})")->implode(', ');
        $text = "No período de {$report->periodLabel()}, foram consolidadas {$s['total']} reclamação(ões) registradas por moradores do Marrequeiro. As categorias mais frequentes foram: {$top}.";
        if (count($s['priority'])) {
            $text .= ' '.count($s['priority']).' demanda(s) foram classificadas pela equipe como de prioridade alta ou urgente.';
        }
        if ($s['unresolved']) {
            $text .= " {$s['unresolved']} demanda(s) seguem sem solução até a emissão deste relatório.";
        }

        return $text;
    }

    public function suggestConclusion(Report $report): string
    {
        $s = $report->stats ?? [];
        if (($s['total'] ?? 0) === 0) {
            return '';
        }
        $regions = collect($s['by_region'] ?? [])->take(3)->keys()->implode(', ');
        $text = $regions
            ? "Os principais problemas identificados concentram-se nas seguintes localidades: {$regions}."
            : 'Os problemas relatados afetam diretamente o dia a dia dos moradores do Marrequeiro.';
        if (! empty($s['recurring'])) {
            $text .= ' Há problemas recorrentes, com múltiplos relatos sobre a mesma situação: '.collect($s['recurring'])->take(5)->map(fn ($n, $k) => "{$k} ({$n} relatos)")->implode('; ').'.';
        }

        return $text;
    }

    /** Monta os dados usados pelo template do PDF */
    public function viewData(Report $report): array
    {
        $report->loadMissing('recipient', 'finalizer', 'generator');
        $complaints = $report->complaints()
            ->with(['category', 'subcategory', 'attachments' => fn ($q) => $q->where('type', 'image')])
            ->orderBy('created_at')->get();

        $images = [];
        foreach ($complaints as $complaint) {
            if (! $complaint->pivot->include_evidence) {
                continue;
            }
            foreach ($complaint->attachments->take(6) as $attachment) {
                if ($data = $this->thumbnail($attachment->disk, $attachment->path)) {
                    $images[$complaint->id][] = $data;
                }
            }
        }

        return [
            'report' => $report,
            'complaints' => $complaints,
            'images' => $images,
            'stats' => $report->stats ?? [],
            'logo' => $this->logoDataUri(),
            'restricted' => $report->is_restricted,
            'contact' => Setting::get('contact_email'),
        ];
    }

    public function pdf(Report $report)
    {
        return Pdf::loadView('pdf.report', $this->viewData($report))
            ->setPaper('a4')
            ->setOption(['isRemoteEnabled' => false, 'isPhpEnabled' => true, 'defaultFont' => 'DejaVu Sans']);
    }

    /** Finaliza: gera e arquiva o PDF. NÃO envia nada a terceiros. */
    public function finalize(Report $report): void
    {
        $this->refreshStats($report);
        $report->status = ReportStatus::Finalized;
        $report->finalized_by = Auth::id();
        $report->finalized_at = now();

        $path = "reports/{$report->number}.pdf";
        Storage::disk(config('voz.private_disk'))->put($path, $this->pdf($report)->output());
        $report->file_path = $path;
        $report->save();

        AuditLogger::log('report.finalize', $report, "Relatório {$report->number} finalizado".($report->is_restricted ? ' (versão RESTRITA com identificação)' : ''));
    }

    /** Período padrão do relatório semanal: segunda a domingo da semana anterior */
    public static function previousWeek(): array
    {
        $start = now()->subWeek()->startOfWeek(CarbonInterface::MONDAY);

        return [$start->copy(), $start->copy()->endOfWeek(CarbonInterface::SUNDAY)];
    }

    protected function thumbnail(string $disk, string $path): ?string
    {
        try {
            $raw = Storage::disk($disk)->get($path);
            $img = $raw ? @imagecreatefromstring($raw) : false;
            if (! $img) {
                return null;
            }
            $w = imagesx($img);
            $h = imagesy($img);
            $nw = min(1000, $w);
            $nh = (int) round($h * $nw / $w);
            $thumb = imagecreatetruecolor($nw, $nh);
            imagecopyresampled($thumb, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            ob_start();
            imagejpeg($thumb, null, 75);
            $jpeg = ob_get_clean();
            imagedestroy($img);
            imagedestroy($thumb);

            return 'data:image/jpeg;base64,'.base64_encode($jpeg);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function logoDataUri(): string
    {
        // Brasão do P.A. Marrequeiro (versão reduzida, para manter o PDF leve)
        return 'data:image/png;base64,'.base64_encode(file_get_contents(resource_path('images/brasao-pdf.png')));
    }

    /** @return Collection<int, ComplaintCategory> */
    public function categories(): Collection
    {
        return ComplaintCategory::ordered()->get();
    }
}
