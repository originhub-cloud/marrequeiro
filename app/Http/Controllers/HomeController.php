<?php

namespace App\Http\Controllers;

use App\Models\CommunityPost;
use App\Models\News;
use App\Services\StatsService;

class HomeController extends Controller
{
    public function __invoke(StatsService $stats)
    {
        return view('home', [
            'indicators' => $stats->publicIndicators(),
            'featured' => $this->featured(),
            'results' => $this->results(),
            'news' => News::published()->latest('published_at')->take(3)->get(),
        ]);
    }

    /** Somente as demandas selecionadas pela equipe no painel */
    protected function featured()
    {
        return CommunityPost::featuredDemands()->take(CommunityPost::HOME_LIMIT)->get();
    }

    /** Resultados escolhidos no painel ("Resultados alcançados"); sem escolha, os mais recentes */
    protected function results()
    {
        $base = fn () => CommunityPost::verifiedResults()->with([...CommunityPost::CARD_RELATIONS, 'solvedBy']);
        $chosen = $base()->whereNotNull('featured_result_at')->orderBy('featured_result_at')->take(CommunityPost::HOME_LIMIT)->get();

        return $chosen->isNotEmpty() ? $chosen
            : $base()->latest('verified_at')->take(CommunityPost::HOME_LIMIT)->get();
    }
}
