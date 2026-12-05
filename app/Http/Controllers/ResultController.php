<?php

namespace App\Http\Controllers;

use App\Enums\SolutionStage;
use App\Models\CommunityPost;

class ResultController extends Controller
{
    public function index()
    {
        return view('results.index', [
            // Somente soluções verificadas pela equipe contam como resultado
            'verified' => CommunityPost::verifiedResults()->with([...CommunityPost::CARD_RELATIONS, 'solvedBy'])->latest('verified_at')->paginate(9),
            'inProgress' => CommunityPost::published()
                ->whereIn('solution_stage', [SolutionStage::Informed->value, SolutionStage::InExecution->value])
                ->with('category')->latest('updated_at')->take(6)->get(),
            'counts' => [
                'verified' => CommunityPost::verifiedResults()->count(),
                'in_execution' => CommunityPost::published()->where('solution_stage', SolutionStage::InExecution->value)->count(),
                'informed' => CommunityPost::published()->where('solution_stage', SolutionStage::Informed->value)->count(),
            ],
        ]);
    }
}
