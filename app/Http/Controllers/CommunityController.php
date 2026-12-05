<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintStatus;
use App\Models\CommunityPost;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Services\CommunityService;
use Illuminate\Http\Request;

class CommunityController extends Controller
{
    /**
     * Mural: "Demandas em destaque" (somente as selecionadas no painel) e todas as reclamações
     * ainda não resolvidas. Assuntos sensíveis e reclamações ocultadas pela equipe não aparecem;
     * o nome de quem registrou nunca é exibido.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'categoria' => ['nullable', 'integer'],
            'status' => ['nullable', 'string'],
            'busca' => ['nullable', 'string', 'max:100'],
        ]);
        $status = ComplaintStatus::tryFrom($filters['status'] ?? '');

        $complaints = Complaint::onMural()
            ->with(['category', 'attachments', 'communityPosts' => fn ($q) => $q->published()])
            ->when($filters['categoria'] ?? null, fn ($q, $v) => $q->where('complaint_category_id', $v))
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($filters['busca'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('title', 'like', "%{$v}%")->orWhere('description', 'like', "%{$v}%")))
            ->latest()
            ->paginate(12)->withQueryString();

        $featured = CommunityPost::featuredDemands()->take(CommunityPost::HOME_LIMIT)->get();
        $supported = $request->user()
            ? \App\Models\CommunityPostSupport::where('user_id', $request->user()->id)->whereIn('community_post_id', $featured->pluck('id'))->pluck('community_post_id')->all()
            : [];

        return view('community.index', [
            'complaints' => $complaints,
            'featured' => $featured,
            'filters' => $filters,
            'supported' => $supported,
            'categories' => ComplaintCategory::ordered()->where('is_sensitive', false)->get(),
            'statuses' => collect(ComplaintStatus::cases())
                ->reject(fn ($s) => in_array($s, [ComplaintStatus::Resolved, ComplaintStatus::Unresolved, ComplaintStatus::Archived], true))
                ->mapWithKeys(fn ($s) => [$s->value => $s->label()]),
        ]);
    }

    public function show(Request $request, CommunityPost $post)
    {
        abort_unless($post->is_published && $post->published_at, 404);

        $post->load([...CommunityPost::CARD_RELATIONS, 'updates', 'solvedBy']);

        return view('community.show', [
            'post' => $post,
            'supported' => $post->isSupportedBy($request->user()),
            'related' => CommunityPost::published()->where('id', '!=', $post->id)->where('complaint_category_id', $post->complaint_category_id)->with('category')->latest('published_at')->take(3)->get(),
        ]);
    }

    public function support(Request $request, CommunityPost $post, CommunityService $service)
    {
        abort_unless($post->is_published, 404);
        $added = $service->support($post, $request->user());

        return $this->respond($request, $post->fresh(), $added ? 'Obrigado! Seu apoio foi registrado.' : 'Você já apoia esta demanda.', true);
    }

    public function unsupport(Request $request, CommunityPost $post, CommunityService $service)
    {
        $service->unsupport($post, $request->user());

        return $this->respond($request, $post->fresh(), 'Seu apoio foi removido.', false);
    }

    protected function respond(Request $request, CommunityPost $post, string $message, bool $supported)
    {
        if ($request->expectsJson()) {
            return response()->json(['supported' => $supported, 'count' => $post->supports_count, 'message' => $message]);
        }

        return back()->with('success', $message);
    }
}
