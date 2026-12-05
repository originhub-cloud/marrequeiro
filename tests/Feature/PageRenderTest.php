<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Garante que todas as páginas renderizam sem erros, vazias e com dados */
class PageRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    public function test_public_pages_render_for_guests(): void
    {
        foreach (['/', '/reclamar', '/acompanhar', '/como-funciona', '/categorias', '/mural', '/resultados', '/noticias', '/prestacao-contas', '/sobre', '/contato', '/privacidade', '/termos'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_resident_area_renders(): void
    {
        $user = $this->resident();
        Complaint::factory()->create(['user_id' => $user->id]);
        $this->actingAs($user);
        foreach (['/minhas-reclamacoes', '/notificacoes', '/perfil'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/painel')->assertRedirect(route('my-complaints.index'));
    }

    public function test_admin_pages_render_empty_and_with_data(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $pages = [
            'admin.dashboard', 'admin.complaints.index', 'admin.demands.index', 'admin.demands.create', 'admin.community.index',
            'admin.community.create', 'admin.recipients.index', 'admin.recipients.create', 'admin.reports.index', 'admin.reports.create',
            'admin.forwardings.index', 'admin.forwardings.create', 'admin.responses.index', 'admin.responses.create', 'admin.news.index',
            'admin.news.create', 'admin.accountability.index', 'admin.categories.index', 'admin.categories.create',
            'admin.users.index', 'admin.users.create', 'admin.roles.index', 'admin.settings.edit', 'admin.audit.index', 'admin.contact-messages.index',
        ];
        foreach ($pages as $name) {
            $this->get(route($name))->assertOk();
        }

        Complaint::factory()->count(3)->create();
        $complaint = Complaint::first();
        $this->get(route('admin.dashboard', ['periodo' => '30']))->assertOk();
        $this->get(route('admin.complaints.index', ['q' => 'poste', 'status' => 'received']))->assertOk();
        $this->get(route('admin.complaints.show', $complaint))->assertOk()->assertSee($complaint->protocol);
        $this->get(route('admin.categories.edit', ComplaintCategory::first()))->assertOk();
        $this->get(route('admin.users.edit', $admin))->assertOk();
        $this->get('/painel')->assertRedirect(route('admin.dashboard'));
    }
}
