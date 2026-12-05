<?php

namespace Tests\Feature;

use App\Enums\ForwardingStatus;
use App\Enums\RecipientType;
use App\Models\ForwardingBatch;
use App\Models\Recipient;
use App\Models\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        Storage::fake('local');
    }

    protected function batch(array $report = [], array $batch = []): ForwardingBatch
    {
        Storage::disk('local')->put('reports/r.pdf', '%PDF-1.4 teste');
        $recipient = Recipient::create(['name' => 'Secretaria de Obras', 'type' => RecipientType::cases()[0], 'is_active' => true]);
        $r = (new Report)->forceFill(array_merge([
            'title' => 'Relatório de novembro', 'period_start' => now()->subMonth(), 'period_end' => now(),
            'status' => 'finalized', 'file_path' => 'reports/r.pdf', 'finalized_at' => now(),
            'number' => 'REL-'.uniqid(),
        ], $report));
        $r->save();

        return tap((new ForwardingBatch)->forceFill(array_merge([
            'recipient_id' => $recipient->id, 'report_id' => $r->id, 'subject' => 'Demandas',
            'status' => ForwardingStatus::Sent, 'channel' => 'email', 'sent_at' => now()->setDate(2026, 11, 20),
            'number' => 'ENC-'.uniqid(),
        ], $batch)))->save();
    }

    public function test_admin_publishes_sent_report_and_public_can_download(): void
    {
        $batch = $this->batch();

        // Não publicado: fora da página e download 404
        $this->get('/prestacao-contas')->assertOk()->assertDontSee('Secretaria de Obras');
        $this->get(route('accountability.download', $batch))->assertNotFound();

        $this->actingAs($this->admin())->get(route('admin.accountability.index'))->assertOk()->assertSee('Secretaria de Obras');
        // Botão "Prestar contas" na tela do encaminhamento
        $this->get(route('admin.forwardings.show', $batch))->assertOk()->assertSee('Prestar contas')
            ->assertSee(route('admin.accountability.toggle', $batch));
        $this->post(route('admin.accountability.toggle', $batch))->assertRedirect();
        $this->assertNotNull($batch->fresh()->public_accountability_at);
        $this->get(route('admin.forwardings.show', $batch))->assertSee('Ver na Prestação de contas');

        auth()->logout();
        $this->get('/prestacao-contas')->assertOk()->assertSee('Secretaria de Obras')->assertSee('20/11/2026');
        $res = $this->get(route('accountability.download', $batch));
        $res->assertOk();
        $this->assertStringContainsString('relatorio-secretaria-de-obras-2026-11-20.pdf', $res->headers->get('Content-Disposition'));

        // Retirar do site
        $this->actingAs($this->admin())->post(route('admin.accountability.toggle', $batch))->assertRedirect();
        $this->assertNull($batch->fresh()->public_accountability_at);
        $this->get(route('accountability.download', $batch))->assertNotFound();
    }

    public function test_restricted_or_unsent_reports_cannot_be_published(): void
    {
        $restricted = $this->batch(['is_restricted' => true]);
        $this->actingAs($this->admin())->post(route('admin.accountability.toggle', $restricted))->assertStatus(422);

        // Mesmo forçando no banco, relatório restrito nunca é servido
        $restricted->forceFill(['public_accountability_at' => now()])->save();
        auth()->logout();
        $this->get(route('accountability.download', $restricted))->assertNotFound();

        $unsent = $this->batch([], ['status' => ForwardingStatus::Preparing, 'sent_at' => null]);
        $this->actingAs($this->admin())->post(route('admin.accountability.toggle', $unsent))->assertStatus(422);
    }

    public function test_report_can_be_linked_later_to_enable_accountability(): void
    {
        $batch = $this->batch([], ['report_id' => null]);
        $report = Report::firstOrFail();
        $this->actingAs($this->admin())->get(route('admin.forwardings.show', $batch))
            ->assertSee('Vincular relatório')->assertDontSee('btn-green"><svg', false);

        $this->post(route('admin.forwardings.attach-report', $batch), ['report_id' => $report->id])->assertSessionHas('success');
        $this->assertSame($report->id, $batch->fresh()->report_id);
        $this->get(route('admin.forwardings.show', $batch))->assertSee('Prestar contas');

        // Já vinculado: não troca
        $this->post(route('admin.forwardings.attach-report', $batch), ['report_id' => $report->id])->assertStatus(422);
    }

    public function test_admin_page_requires_permission_and_polls_page_is_gone(): void
    {
        $this->get(route('admin.accountability.index'))->assertNotFound();
        $this->get('/prioridades')->assertNotFound();
    }
}
