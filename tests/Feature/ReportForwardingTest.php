<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Enums\ForwardingStatus;
use App\Enums\RecipientType;
use App\Models\Complaint;
use App\Models\ForwardingBatch;
use App\Models\Recipient;
use App\Models\RecipientResponse;
use App\Models\Report;
use Database\Factories\ComplaintFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportForwardingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        Storage::fake('local');
    }

    protected function recipient(): Recipient
    {
        return Recipient::create(['name' => 'Secretaria de Obras', 'type' => RecipientType::cases()[0], 'email' => 'obras@example.gov.br', 'is_active' => true]);
    }

    public function test_weekly_report_command_includes_sensitive_complaints_without_evidence(): void
    {
        $lastWeek = now()->subWeek()->startOfWeek()->addDays(2);
        $normal = Complaint::factory()->create(['created_at' => $lastWeek]);
        $sensitive = Complaint::factory()->sensitive()->create(['created_at' => $lastWeek]);
        Complaint::factory()->create(['created_at' => now()]); // fora do período

        $this->artisan('voz:weekly-report')->assertSuccessful();

        $report = Report::firstOrFail();
        $this->assertSame('weekly', $report->type);
        $this->assertTrue($report->isDraft());
        $this->assertEqualsCanonicalizing([$normal->id, $sensitive->id], $report->complaints()->pluck('complaints.id')->all());
        $this->assertFalse((bool) $report->complaints()->where('complaints.id', $sensitive->id)->first()->pivot->include_evidence);
        $this->assertSame(0, ForwardingBatch::count(), 'Nada é encaminhado automaticamente');

        // Rodar de novo não duplica
        $this->artisan('voz:weekly-report')->assertSuccessful();
        $this->assertSame(1, Report::count());
    }

    public function test_pdf_generation_and_finalization_never_mark_anything_as_sent(): void
    {
        $complaint = Complaint::factory()->create(['created_at' => now()->subDays(2)]);
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.reports.store'), [
            'period_start' => now()->subWeek()->toDateString(), 'period_end' => now()->toDateString(),
        ])->assertRedirect();
        $report = Report::firstOrFail();

        $pdf = $this->get(route('admin.reports.pdf', $report));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->post(route('admin.reports.finalize', $report))->assertRedirect();
        $report->refresh();
        $this->assertFalse($report->isDraft());
        Storage::disk('local')->assertExists($report->file_path);
        $this->get(route('admin.reports.download', $report))->assertOk();

        $this->assertSame(ComplaintStatus::Received, $complaint->fresh()->status);
        $this->assertSame(0, ForwardingBatch::count());
    }

    public function test_public_report_pdf_omits_personal_data(): void
    {
        Complaint::factory()->create(['created_at' => now()->subDay()]);
        $this->actingAs($this->admin())->post(route('admin.reports.store'), [
            'period_start' => now()->subWeek()->toDateString(), 'period_end' => now()->toDateString(),
        ]);
        $report = Report::firstOrFail();
        $html = view('pdf.report', app(\App\Services\ReportService::class)->viewData($report))->render();
        $this->assertStringNotContainsString('maria@example.com', $html);
        $this->assertStringNotContainsString('Maria Teste', $html);
        // PDF enxuto: identificação centralizada, total, detalhamento e conclusão
        $this->assertStringNotContainsString($report->number, $html);
        $this->assertStringNotContainsString('Indicadores do período', $html);
        $this->assertStringContainsString('Resumo executivo', $html);
        $this->assertStringContainsString('Detalhamento', $html);
        $this->assertStringContainsString('Conclusão', $html);
    }

    public function test_forwarding_lifecycle_updates_complaints_only_on_manual_confirmation(): void
    {
        $recipient = $this->recipient();
        $complaint = Complaint::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.forwardings.store'), [
            'recipient_ids' => [$recipient->id], 'subject' => 'Reparo de iluminação', 'complaint_ids' => [$complaint->id],
        ])->assertRedirect();
        $batch = ForwardingBatch::firstOrFail();
        $this->assertSame(ForwardingStatus::Preparing, $batch->status);
        $this->assertNull($batch->sent_at);
        $this->assertSame(ComplaintStatus::Received, $complaint->fresh()->status);

        // "Enviado" exige o meio de envio
        $this->post(route('admin.forwardings.status', $batch), ['status' => 'sent'])->assertSessionHasErrors('channel');

        $this->post(route('admin.forwardings.status', $batch), [
            'status' => 'sent', 'channel' => 'email', 'sent_at' => now()->subHour()->format('Y-m-d H:i'), 'external_protocol' => 'OF-123',
            'receipts' => [UploadedFile::fake()->createWithContent('comprovante.pdf', $this->fakeBytes('pdf'))],
        ])->assertRedirect();

        $batch->refresh();
        $this->assertSame(ForwardingStatus::Sent, $batch->status);
        $this->assertSame($admin->id, $batch->sent_by);
        $this->assertCount(1, $batch->documents);
        $this->assertSame(ComplaintStatus::Forwarded, $complaint->fresh()->status);
        $this->get(route('admin.forwardings.show', $batch))->assertOk()->assertSee('OF-123');
        $this->get(route('admin.documents.show', $batch->documents->first()))->assertOk();
    }

    public function test_response_registration_and_reviewed_publication(): void
    {
        $recipient = $this->recipient();
        $complaint = Complaint::factory()->create();
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.forwardings.store'), [
            'recipient_ids' => [$recipient->id], 'subject' => 'Reparo', 'complaint_ids' => [$complaint->id],
        ]);
        $batch = ForwardingBatch::firstOrFail();
        $this->post(route('admin.forwardings.status', $batch), ['status' => 'sent', 'channel' => 'email']);

        $this->post(route('admin.responses.store'), [
            'forwarding_batch_id' => $batch->id, 'recipient_id' => $recipient->id,
            'received_at' => now()->format('Y-m-d H:i'), 'classification' => 'in_progress',
            'content' => 'Ofício interno: equipe do servidor Fulano fará o reparo na próxima semana.',
        ])->assertRedirect();

        $response = RecipientResponse::firstOrFail();
        $this->assertFalse($response->is_public);
        $this->assertSame(ForwardingStatus::Answered, $batch->fresh()->status);

        // Publicação exige confirmação de revisão
        $this->post(route('admin.responses.publish', $response), ['public_summary' => 'Reparo previsto para a próxima semana.'])
            ->assertSessionHasErrors('reviewed');
        $this->post(route('admin.responses.publish', $response), ['public_summary' => 'Reparo previsto para a próxima semana.', 'reviewed' => '1'])
            ->assertRedirect();
        $this->assertTrue($response->fresh()->is_public);

        $this->post(route('logout'));
        $this->post(route('tracking.lookup'), ['protocol' => $complaint->protocol]);
        $this->get(route('tracking.show'))->assertOk()
            ->assertSee('Reparo previsto para a próxima semana.')
            ->assertDontSee('servidor Fulano');
    }
}
