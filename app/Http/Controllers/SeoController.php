<?php

namespace App\Http\Controllers;

use App\Models\CommunityPost;
use App\Models\News;
use Illuminate\Http\Response;

/**
 * robots.txt e sitemap.xml gerados dinamicamente (usam o endereço real do site).
 * O caminho do painel é secreto (VOZ_AUTH_PATH) e por isso NUNCA aparece aqui.
 */
class SeoController extends Controller
{
    public function robots(): Response
    {
        // Fora de produção nada é indexado (evita que um ambiente de testes apareça no Google)
        if (! app()->isProduction()) {
            return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $lines = [
            'User-agent: *',
            'Allow: /',
            // Áreas pessoais e arquivos enviados por moradores não devem ser indexados
            'Disallow: /acompanhar/reclamacao',
            'Disallow: /reclamar/sucesso',
            'Disallow: /minhas-reclamacoes',
            'Disallow: /notificacoes',
            'Disallow: /perfil',
            'Disallow: /painel',
            'Disallow: /arquivos/',
            'Disallow: /mural/fotos/',
            '',
            'Sitemap: '.route('seo.sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $static = [
            ['home', 'daily', '1.0'],
            ['community.index', 'daily', '0.9'],
            ['complaints.create', 'monthly', '0.9'],
            ['results.index', 'weekly', '0.8'],
            ['accountability.index', 'weekly', '0.8'],
            ['news.index', 'daily', '0.8'],
            ['pages.how', 'monthly', '0.7'],
            ['pages.categories', 'monthly', '0.6'],
            ['tracking.index', 'monthly', '0.6'],
            ['pages.about', 'monthly', '0.5'],
            ['pages.contact', 'yearly', '0.4'],
            ['pages.privacy', 'yearly', '0.2'],
            ['pages.terms', 'yearly', '0.2'],
        ];

        $urls = collect($static)->map(fn ($s) => ['loc' => route($s[0]), 'lastmod' => null, 'changefreq' => $s[1], 'priority' => $s[2]]);

        $urls = $urls->concat(News::published()->latest('published_at')->get(['slug', 'updated_at', 'published_at'])
            ->map(fn ($n) => ['loc' => route('news.show', $n), 'lastmod' => $n->updated_at, 'changefreq' => 'monthly', 'priority' => '0.7']));

        $urls = $urls->concat(CommunityPost::published()->latest('published_at')->get()
            ->map(fn ($p) => ['loc' => route('community.show', $p), 'lastmod' => $p->updated_at, 'changefreq' => 'weekly', 'priority' => '0.6']));

        return response()->view('seo.sitemap', ['urls' => $urls], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
