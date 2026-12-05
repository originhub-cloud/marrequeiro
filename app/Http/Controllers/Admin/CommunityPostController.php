<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintStatus;
use App\Enums\SolutionStage;
use App\Http\Controllers\Controller;
use App\Models\CollectiveDemand;
use App\Models\CommunityPost;
use App\Models\CommunityPostImage;
use App\Models\Complaint;
use App\Models\ComplaintAttachment;
use App\Models\ComplaintCategory;
use App\Models\Recipient;
use App\Services\AuditLogger;
use App\Services\CommunityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CommunityPostController extends Controller
{
    public function __construct(protected CommunityService $service) {}

    public function index(Request $request)
    {
        $f = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'situacao' => ['nullable', 'in:publicadas,rascunhos,resultados']]);

        return view('admin.community.index', [
            'posts' => CommunityPost::with('category')
                ->when($f['q'] ?? null, fn ($q, $v) => $q->where('title', 'like', "%{$v}%"))
                ->when(($f['situacao'] ?? null) === 'publicadas', fn ($q) => $q->where('is_published', true))
                ->when(($f['situacao'] ?? null) === 'rascunhos', fn ($q) => $q->where('is_published', false))
                ->when(($f['situacao'] ?? null) === 'resultados', fn ($q) => $q->where('solution_stage', '!=', 'none'))
                ->latest()->paginate(20)->withQueryString(),
            'filters' => $f,
        ]);
    }

    public function create(Request $request)
    {
        $post = new CommunityPost(['status' => ComplaintStatus::InAnalysis, 'is_published' => false]);
        $attachments = collect();
        $source = null;

        if ($id = $request->integer('complaint')) {
            $complaint = Complaint::with('attachments')->findOrFail($id);
            $this->authorize('publish', $complaint);
            $source = $complaint;
            $post->fill([
                'complaint_id' => $complaint->id,
                'complaint_category_id' => $complaint->complaint_category_id,
                'title' => $complaint->title,
                // Texto copiado para REVISÃO: o moderador deve remover dados pessoais antes de publicar
                'description' => $complaint->description,
                'region' => $complaint->region,
                'latitude' => $complaint->latitude,
                'longitude' => $complaint->longitude,
                'status' => $complaint->status,
            ]);
            $attachments = $complaint->attachments->filter->isImage();
        } elseif ($id = $request->integer('demand')) {
            $demand = CollectiveDemand::with('complaints.attachments')->findOrFail($id);
            $source = $demand;
            $post->fill([
                'collective_demand_id' => $demand->id,
                'complaint_category_id' => $demand->complaint_category_id,
                'title' => $demand->title,
                'description' => $demand->description,
                'region' => $demand->region,
                'latitude' => $demand->latitude,
                'longitude' => $demand->longitude,
                'status' => $demand->status,
            ]);
            $attachments = $demand->complaints->flatMap->attachments->filter->isImage()
                ->filter(fn ($a) => ! $a->complaint->is_sensitive || $request->user()->can('complaints.view_sensitive'));
        }

        return view('admin.community.form', [
            'post' => $post,
            'source' => $source,
            'attachments' => $attachments->values(),
            'categories' => ComplaintCategory::ordered()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $post = DB::transaction(function () use ($request, $data) {
            $post = $this->service->save(new CommunityPost, $data);

            $attachmentIds = array_map('intval', $request->input('attachment_ids', []));
            foreach (ComplaintAttachment::whereIn('id', $attachmentIds)->get() as $attachment) {
                if ($attachment->complaint && ($attachment->complaint_id === $post->complaint_id || $post->collectiveDemand?->complaints->contains('id', $attachment->complaint_id))) {
                    $this->service->addImageFromAttachment($post, $attachment);
                }
            }
            foreach ($request->file('images', []) as $file) {
                $this->service->addUploadedImage($post, $file);
            }

            return $post;
        });

        return redirect()->route('admin.community.edit', $post)->with('success', $post->is_published ? 'Publicação criada e publicada no mural.' : 'Publicação salva como rascunho.');
    }

    public function edit(CommunityPost $post)
    {
        $post->load(['images', 'updates', 'complaint', 'collectiveDemand']);

        return view('admin.community.form', [
            'post' => $post,
            'source' => $post->complaint ?? $post->collectiveDemand,
            'attachments' => collect(),
            'categories' => ComplaintCategory::ordered()->get(),
            'recipients' => Recipient::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, CommunityPost $post)
    {
        $data = $this->validated($request, $post);
        $this->service->save($post, $data);
        foreach ($request->file('images', []) as $file) {
            $this->service->addUploadedImage($post, $file);
        }

        return back()->with('success', 'Publicação atualizada.');
    }

    public function destroy(CommunityPost $post)
    {
        $post->images->each->delete();
        $post->delete();
        AuditLogger::log('community.delete', $post, "Publicação removida do mural: {$post->title}");

        return redirect()->route('admin.community.index')->with('success', 'Publicação removida.');
    }

    public function addUpdate(Request $request, CommunityPost $post)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'status' => ['nullable', Rule::enum(ComplaintStatus::class)],
        ]);
        $post->updates()->create(['user_id' => Auth::id(), 'body' => $data['body'], 'status' => $data['status'] ?? null]);
        if (! empty($data['status'])) {
            $post->update(['status' => $data['status']]);
        }
        AuditLogger::log('community.public_update', $post, 'Atualização pública adicionada');

        return back()->with('success', 'Atualização pública publicada.');
    }

    public function addImage(Request $request, CommunityPost $post)
    {
        $data = $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'kind' => ['required', 'in:general,before,after'],
            'caption' => ['nullable', 'string', 'max:255'],
            'confirm_no_personal_data' => ['accepted'],
        ], ['confirm_no_personal_data.accepted' => 'Confirme que a imagem não expõe pessoas, placas ou dados pessoais.']);
        $this->service->addUploadedImage($post, $request->file('image'), $data['kind'], $data['caption'] ?? null);

        return back()->with('success', 'Imagem adicionada (metadados e localização GPS removidos).');
    }

    public function removeImage(CommunityPost $post, CommunityPostImage $image)
    {
        abort_unless($image->community_post_id === $post->id, 404);
        $image->delete();

        return back()->with('success', 'Imagem removida.');
    }

    /**
     * Prestação de contas: distingue solução informada, em execução e verificada.
     * Somente "verificada" aparece em Resultados, exige confirmação explícita da equipe.
     */
    public function updateSolution(Request $request, CommunityPost $post)
    {
        $data = $request->validate([
            'solution_stage' => ['required', Rule::enum(SolutionStage::class)],
            'solution_description' => ['nullable', 'string', 'max:5000', 'required_unless:solution_stage,none'],
            'solved_on' => ['nullable', 'date', 'before_or_equal:today', 'required_if:solution_stage,verified'],
            'solved_by_recipient_id' => ['nullable', 'integer', 'exists:recipients,id'],
            'verification_confirmed' => ['nullable', 'accepted_if:solution_stage,verified'],
        ], [
            'verification_confirmed.accepted_if' => 'Para marcar como verificada, confirme que a equipe comprovou a solução no local.',
            'solved_on.required_if' => 'Informe a data da solução.',
        ]);

        $stage = SolutionStage::from($data['solution_stage']);
        $old = $post->solution_stage;

        DB::transaction(function () use ($post, $data, $stage, $old) {
            $post->fill([
                'solution_stage' => $stage,
                'solution_description' => $data['solution_description'] ?? null,
                'solved_on' => $data['solved_on'] ?? null,
                'solved_by_recipient_id' => $data['solved_by_recipient_id'] ?? null,
            ]);
            if ($stage === SolutionStage::Verified && $old !== SolutionStage::Verified) {
                $post->verified_by = Auth::id();
                $post->verified_at = now();
                $post->status = ComplaintStatus::Resolved;
            } elseif ($stage !== SolutionStage::Verified) {
                $post->verified_by = null;
                $post->verified_at = null;
                // Deixou de ser resultado verificado: sai do destaque da página inicial
                $post->featured_result_at = null;
            }
            $post->save();

            if ($old !== $stage) {
                $post->updates()->create([
                    'user_id' => Auth::id(),
                    'status' => $stage === SolutionStage::Verified ? ComplaintStatus::Resolved : null,
                    'body' => match ($stage) {
                        SolutionStage::Informed => 'O órgão responsável informou uma solução. Aguardando execução e verificação.',
                        SolutionStage::InExecution => 'A solução está em execução.',
                        SolutionStage::Verified => 'Solução verificada pela equipe. Problema resolvido!',
                        SolutionStage::None => 'Registro de solução removido.',
                    },
                ]);
            }
        });

        AuditLogger::log('community.solution', $post, "Solução de \"{$post->title}\": {$old->label()} → {$stage->label()}");

        return back()->with('success', 'Prestação de contas atualizada.');
    }

    protected function validated(Request $request, ?CommunityPost $post = null): array
    {
        $publishing = $request->boolean('is_published');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:5000'],
            'complaint_category_id' => ['required', 'integer', 'exists:complaint_categories,id'],
            'region' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'status' => ['required', Rule::enum(ComplaintStatus::class)],
            'is_published' => ['boolean'],
            'is_featured' => ['boolean'],
            'complaint_id' => ['nullable', 'integer', 'exists:complaints,id'],
            'collective_demand_id' => ['nullable', 'integer', 'exists:collective_demands,id'],
            'attachment_ids' => ['nullable', 'array'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            // Moderação obrigatória para publicar
            'moderation_checked' => [$publishing ? 'accepted' : 'nullable'],
        ], [
            'moderation_checked.accepted' => 'Para publicar, confirme a revisão de moderação (sem dados pessoais, acusações, ou identificação de vítimas).',
        ], ['title' => 'título', 'description' => 'descrição', 'region' => 'região']);

        $except = ['attachment_ids', 'images', 'moderation_checked'];
        if ($post?->exists) {
            // A origem (reclamação/demanda) não muda após a criação
            $except = array_merge($except, ['complaint_id', 'collective_demand_id']);
        }

        return collect($data)->except($except)->all();
    }
}
