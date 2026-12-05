<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Models\CommunityPost;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResultsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    protected function makePost(array $attrs = []): CommunityPost
    {
        $title = $attrs['title'] ?? 'Publicação '.Str::random(6);

        return CommunityPost::forceCreate(array_merge([
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'description' => 'Descrição pública revisada.',
            'complaint_category_id' => ComplaintCategory::value('id'),
            'status' => ComplaintStatus::Forwarded,
            'is_published' => true,
            'published_at' => now(),
            'solution_stage' => 'none',
        ], $attrs));
    }

    protected function makeResult(array $attrs = []): CommunityPost
    {
        return $this->makePost(array_merge([
            'status' => ComplaintStatus::Resolved,
            'solution_stage' => 'verified',
            'solution_description' => 'Poste trocado pela prefeitura.',
            'solved_on' => now()->subDay(),
            'verified_at' => now(),
        ], $attrs));
    }

    public function test_admin_results_page_lists_pending_resolved_complaints(): void
    {
        $resolved = Complaint::factory()->create(['title' => 'Rua escura resolvida', 'status' => ComplaintStatus::Resolved]);
        $this->makeResult(['title' => 'Iluminação da praça']);

        $this->actingAs($this->admin())->get(route('admin.results.index'))->assertOk()
            ->assertSee('Rua escura resolvida')
            ->assertSee('Iluminação da praça')
            ->assertSee(route('admin.community.create', ['complaint' => $resolved->id]), false);

        $this->actingAs($this->resident())->get(route('admin.results.index'))->assertForbidden();
    }

    public function test_chosen_results_are_the_ones_shown_on_the_home_page(): void
    {
        $chosen = $this->makeResult(['title' => 'Resultado escolhido']);
        $this->makeResult(['title' => 'Resultado não escolhido']);

        $this->actingAs($this->admin())->post(route('admin.results.toggle', $chosen))->assertRedirect();
        $this->assertNotNull($chosen->fresh()->featured_result_at);

        $this->get('/')->assertOk()->assertSee('Resultado escolhido')->assertDontSee('Resultado não escolhido');

        // Retirar do destaque volta ao automático (mais recentes)
        $this->post(route('admin.results.toggle', $chosen))->assertRedirect();
        $this->assertNull($chosen->fresh()->featured_result_at);
        $this->get('/')->assertSee('Resultado não escolhido');
    }

    public function test_featured_results_are_limited_and_must_be_verified(): void
    {
        $admin = $this->admin();
        for ($i = 0; $i < CommunityPost::HOME_LIMIT; $i++) {
            $this->makeResult(['featured_result_at' => now()]);
        }
        $extra = $this->makeResult();
        $this->actingAs($admin)->post(route('admin.results.toggle', $extra))->assertSessionHas('error');
        $this->assertNull($extra->fresh()->featured_result_at);

        $notVerified = $this->makePost();
        $this->post(route('admin.results.toggle', $notVerified))->assertStatus(422);
    }

    public function test_featured_demands_can_be_chosen(): void
    {
        $demand = $this->makePost(['title' => 'Demanda escolhida']);
        $this->makePost(['title' => 'Demanda comum']);

        $this->actingAs($this->admin())->post(route('admin.results.toggle-demand', $demand))->assertRedirect();
        $this->assertTrue($demand->fresh()->is_featured);
        $this->get('/')->assertSee('Demanda escolhida')->assertDontSee('Demanda comum');
    }

    public function test_reports_include_sensitive_complaints_by_default_with_option_to_exclude(): void
    {
        $admin = $this->admin();
        $sensitive = Complaint::factory()->sensitive()->create(['title' => 'Assalto na rua', 'created_at' => now()->subDay()]);
        $normal = Complaint::factory()->create(['created_at' => now()->subDay()]);
        $period = ['period_start' => now()->subWeek()->toDateString(), 'period_end' => now()->toDateString()];

        $this->actingAs($admin)->post(route('admin.reports.store'), $period)->assertRedirect();
        $report = \App\Models\Report::latest('id')->first();
        $this->assertEqualsCanonicalizing([$sensitive->id, $normal->id], $report->complaints()->pluck('complaints.id')->all());
        $this->get(route('admin.reports.show', $report))->assertOk()->assertSee('Assalto na rua');

        $this->post(route('admin.reports.store'), $period + ['exclude_sensitive' => '1'])->assertRedirect();
        $this->assertSame([$normal->id], \App\Models\Report::latest('id')->first()->complaints()->pluck('complaints.id')->all());
    }
}
