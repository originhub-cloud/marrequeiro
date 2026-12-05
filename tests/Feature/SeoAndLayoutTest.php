<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAndLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    protected function news(int $i = 1): News
    {
        return News::create(['title' => "Notícia {$i}", 'slug' => "noticia-{$i}", 'summary' => "Resumo {$i}", 'content' => '<p>Texto</p>', 'status' => 'published', 'published_at' => now()->subMinutes($i)]);
    }

    public function test_robots_blocks_everything_outside_production_and_never_reveals_the_admin_path(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');

        $this->app['env'] = 'production';
        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString('Sitemap: '.route('seo.sitemap'), $robots);
        $this->assertStringContainsString('Disallow: /acompanhar/reclamacao', $robots);
        $this->assertStringNotContainsString(config('voz.auth_path'), $robots);
        $this->assertStringNotContainsString('admin', $robots);
    }

    public function test_sitemap_lists_public_pages_and_published_news(): void
    {
        $news = $this->news();
        News::create(['title' => 'Rascunho', 'slug' => 'rascunho', 'summary' => 'x', 'content' => 'x', 'status' => 'draft']);

        $res = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringContainsString('application/xml', $res->headers->get('Content-Type'));
        $res->assertSee(route('news.show', $news), false)
            ->assertSee(route('accountability.index'), false)
            ->assertDontSee('rascunho', false)
            ->assertDontSee('/admin', false);
    }

    public function test_pages_have_seo_tags_and_private_pages_are_noindex(): void
    {
        $this->get('/')->assertSee('<link rel="canonical"', false)
            ->assertSee('property="og:image"', false)
            ->assertSee('twitter:card', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('index, follow', false);

        $news = $this->news();
        $this->get(route('news.show', $news))->assertSee('NewsArticle', false)->assertSee('property="og:type" content="article"', false);

        $this->actingAs($this->resident())->get(route('my-complaints.index'))->assertOk()->assertSee('noindex, nofollow', false);
    }

    public function test_news_and_accountability_paginate_after_five_items(): void
    {
        foreach (range(1, 6) as $i) {
            $this->news($i);
        }
        $this->get(route('news.index'))->assertSee('Notícia 5')->assertDontSee('Notícia 6');
        $this->get(route('news.index', ['page' => 2]))->assertSee('Notícia 6');
    }

    public function test_contact_success_message_appears_once_and_tracking_has_no_protocol_guide(): void
    {
        $this->get(route('pages.contact'));
        $this->travel(5)->seconds();
        $html = $this->followingRedirects()->post(route('pages.contact.send'), [
            'name' => 'Ana', 'email' => 'ana@example.com', 'subject' => 'Dúvida', 'message' => 'Gostaria de saber mais sobre o projeto.', 'privacy' => '1',
        ])->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'Mensagem enviada!'));

        $this->get(route('tracking.index'))->assertDontSee('Como ler o protocolo');
    }

    public function test_public_pages_have_no_em_dash_and_hero_uses_the_flag_image(): void
    {
        Complaint::factory()->create(['mural_approved_at' => now()]);
        foreach (['/', '/mural', '/como-funciona', '/categorias', '/resultados', '/noticias', '/prestacao-contas', '/acompanhar', '/reclamar', '/sobre', '/contato', '/privacidade', '/termos'] as $url) {
            $res = $this->get($url)->assertOk();
            $this->assertStringNotContainsString('—', $res->getContent(), "Travessão em {$url}");
        }
        $this->get('/mural')->assertSee('images/bandeira', false);
    }
}
