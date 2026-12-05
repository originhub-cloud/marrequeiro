<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintStatus;
use App\Enums\SolutionStage;
use App\Http\Controllers\Controller;
use App\Models\CollectiveDemand;
use App\Models\CommunityPost;
use App\Models\Complaint;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

/**
 * Resultados alcançados: escolhe o que aparece em destaque na página inicial
 * (resultados verificados e demandas em destaque) e mostra o que ainda falta publicar.
 */
class ResultController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('admin.results.index', [
            'limit' => CommunityPost::HOME_LIMIT,
            'featuredResults' => CommunityPost::verifiedResults()->with('category')
                ->whereNotNull('featured_result_at')->orderBy('featured_result_at')->get(),
            'availableResults' => CommunityPost::verifiedResults()->with('category')
                ->whereNull('featured_result_at')->latest('verified_at')->take(50)->get(),
            // Publicações cuja solução ainda não foi verificada pela equipe
            'awaitingVerification' => CommunityPost::with('category')
                ->where('solution_stage', '!=', SolutionStage::Verified->value)
                ->where(fn ($q) => $q->where('status', ComplaintStatus::Resolved->value)
                    ->orWhereIn('solution_stage', [SolutionStage::Informed->value, SolutionStage::InExecution->value]))
                ->latest('updated_at')->take(30)->get(),
            // Resolvidas que ainda não viraram publicação
            'pendingComplaints' => Complaint::visibleTo($user)->with('category')
                ->where('status', ComplaintStatus::Resolved->value)
                ->whereDoesntHave('communityPosts')
                ->latest('updated_at')->take(30)->get(),
            'pendingDemands' => CollectiveDemand::with('category')
                ->where('status', ComplaintStatus::Resolved->value)
                ->whereDoesntHave('communityPosts')
                ->latest('updated_at')->take(30)->get(),
            'featuredDemands' => CommunityPost::openDemands()->with('category')
                ->where('is_featured', true)->orderByDesc('supports_count')->get(),
            'openDemands' => CommunityPost::openDemands()->with('category')
                ->where('is_featured', false)->orderByDesc('supports_count')->latest('published_at')->take(50)->get(),
        ]);
    }

    public function toggleResult(CommunityPost $post)
    {
        abort_unless($post->is_published && $post->solution_stage === SolutionStage::Verified, 422,
            'Apenas resultados publicados e com solução verificada podem ir para a página inicial.');

        if ($post->isFeaturedResult()) {
            $post->forceFill(['featured_result_at' => null])->save();
            AuditLogger::log('results.unfeature', $post, "Resultado \"{$post->title}\" retirado da página inicial");

            return back()->with('success', 'Resultado retirado da página inicial.');
        }

        if (CommunityPost::whereNotNull('featured_result_at')->count() >= CommunityPost::HOME_LIMIT) {
            return back()->with('error', 'Limite de '.CommunityPost::HOME_LIMIT.' resultados em destaque. Retire um antes de destacar outro.');
        }

        $post->forceFill(['featured_result_at' => now()])->save();
        AuditLogger::log('results.feature', $post, "Resultado \"{$post->title}\" destacado na página inicial");

        return back()->with('success', 'Resultado destacado na página inicial.');
    }

    public function toggleDemand(CommunityPost $post)
    {
        abort_unless($post->is_published && $post->solution_stage !== SolutionStage::Verified, 422,
            'Apenas demandas publicadas e ainda não resolvidas podem ficar em destaque.');

        if (! $post->is_featured && CommunityPost::openDemands()->where('is_featured', true)->count() >= CommunityPost::HOME_LIMIT) {
            return back()->with('error', 'Limite de '.CommunityPost::HOME_LIMIT.' demandas em destaque. Retire uma antes de destacar outra.');
        }

        $post->forceFill(['is_featured' => ! $post->is_featured])->save();
        AuditLogger::log('results.demand_feature', $post, ($post->is_featured ? 'Demanda destacada' : 'Demanda retirada do destaque').": \"{$post->title}\"");

        return back()->with('success', $post->is_featured ? 'Demanda destacada na página inicial.' : 'Demanda retirada do destaque.');
    }
}
