<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Services\CodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    public function test_protocols_follow_the_daily_sequence_and_date(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 2)->setTime(10, 0));
        $a = Complaint::factory()->create();
        $b = Complaint::factory()->create();
        $this->assertSame('01-12-26', $a->protocol);
        $this->assertSame('02-12-26', $b->protocol);

        // Outro dia do mesmo mês continua a sequência; o mês seguinte recomeça
        $this->travelTo(now()->setDate(2026, 12, 20)->setTime(8, 0));
        $this->assertSame('03-12-26', Complaint::factory()->create()->protocol);
        $this->travelTo(now()->setDate(2027, 1, 5)->setTime(8, 0));
        $this->assertSame('01-01-27', Complaint::factory()->create()->protocol);

        $this->assertSame('01-12-26', CodeGenerator::normalizeProtocol('011226'));
        $this->assertSame('01-12-26', CodeGenerator::normalizeProtocol(' 01-12-26 '));
        $this->assertSame('123-12-26', CodeGenerator::normalizeProtocol('1231226'));
    }

    public function test_protocol_alone_shows_only_the_progress_never_the_content(): void
    {
        $complaint = Complaint::factory()->create(['title' => 'Título secreto', 'description' => 'Descrição que não deve aparecer na consulta.']);
        $complaint->histories()->create(['to_status' => ComplaintStatus::Received, 'note' => 'Reclamação registrada pelo morador.', 'is_public' => true]);

        // O morador digita só os números
        $this->post(route('tracking.lookup'), ['protocol' => str_replace('-', '', $complaint->protocol)])
            ->assertRedirect(route('tracking.show'));

        $this->get(route('tracking.show'))->assertOk()
            ->assertSee($complaint->protocol)
            ->assertSee('Reclamação registrada pelo morador.')
            ->assertDontSee('Título secreto')
            ->assertDontSee('Descrição que não deve aparecer')
            ->assertDontSee('maria@example.com');
    }

    public function test_unknown_protocol_is_rejected(): void
    {
        $this->post(route('tracking.lookup'), ['protocol' => '99-01-20'])->assertSessionHasErrors('protocol');
        $this->get(route('tracking.show'))->assertRedirect(route('tracking.index'));
    }

    public function test_tracking_lookup_is_rate_limited(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->post(route('tracking.lookup'), ['protocol' => '99-01-20']);
        }
        $this->post(route('tracking.lookup'), ['protocol' => '99-01-20'])->assertStatus(429);
    }

    public function test_private_evidence_is_only_for_who_registered(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('complaints/1/arquivo.png', $this->fakeBytes('png'));
        $complaint = Complaint::factory()->create();
        $attachment = $complaint->attachments()->create([
            'disk' => 'local', 'path' => 'complaints/1/arquivo.png', 'original_name' => 'foto.png',
            'mime_type' => 'image/png', 'type' => 'image', 'size' => 70,
        ]);

        $this->get(route('attachments.show', $attachment))->assertForbidden();
        $this->actingAs($this->resident())->get(route('attachments.show', $attachment))->assertForbidden();
        $this->post(route('logout'));

        // Saber o protocolo não dá acesso às evidências
        $this->post(route('tracking.lookup'), ['protocol' => $complaint->protocol]);
        $this->get(route('attachments.show', $attachment))->assertForbidden();

        // Quem registrou (mesmo aparelho) vê
        $this->withSession(['tracking.complaint_ids' => [$complaint->id]])
            ->get(route('attachments.show', $attachment))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_resident_sees_only_own_complaints(): void
    {
        $owner = $this->resident();
        $other = $this->resident();
        $complaint = Complaint::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->get(route('my-complaints.show', $complaint->protocol))->assertOk();
        $this->actingAs($other)->get(route('my-complaints.show', $complaint->protocol))->assertForbidden();
    }
}
