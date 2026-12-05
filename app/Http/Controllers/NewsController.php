<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    public function index()
    {
        return view('news.index', ['news' => News::published()->with('author')->latest('published_at')->paginate(5)]);
    }

    public function show(Request $request, News $news)
    {
        // Rascunhos só podem ser pré-visualizados pela equipe com permissão
        if (! $news->isPublished()) {
            abort_unless($request->user()?->can('news.manage'), 404);
        }

        return view('news.show', [
            'news' => $news->load('author'),
            'more' => News::published()->where('id', '!=', $news->id)->latest('published_at')->take(3)->get(),
        ]);
    }
}
