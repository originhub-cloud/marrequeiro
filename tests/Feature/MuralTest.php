<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Enums\RecipientType;
use App\Models\CommunityPost;
use App\Models\Complaint;
use App\Models\ComplaintAttachment;
use App\Models\ForwardingBatch;
use App\Models\News;
use App\Models\Recipient;
use App\Models\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MuralTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        Storage::fake('local');
        Storage::fake('public');
    }

    protected function withPhoto(Complaint $complaint): ComplaintAttachment
    {
        $path = "complaints/{$complaint->id}/foto.png";
        Storage::disk('local')->put($path, $this->fakeBytes('png'));

        return $complaint->attachments()->create(['disk' => 'local', 'path' => $path, 'original_name' => 'foto.png', 'mime_type' => 'image/png', 'type' => 'image', 'size' => 70]);
    }

    public function test_mural_shows_only_open_complaints_approved_by_the_team(): void
    {
        $open = Complaint::factory()->create(['title' => 'Poste apagado na praça', 'mural_approved_at' => now()]);
        Complaint::factory()->create(['title' => 'Ainda não revisada']);
        Complaint::factory()->create(['title' => 'Rua já consertada', 'status' => ComplaintStatus::Resolved, 'mural_approved_at' => now()]);
        Complaint::factory()->sensitive()->create(['title' => 'Ameaça na vizinhança', 'mural_approved_at' => now()]);

        $this->get(route('community.index'))->assertOk()
            ->assertSee('Poste apagado na praça')
            ->assertDontSee('Ainda não revisada')
            ->assertDontSee('Rua já consertada')
            ->assertDontSee('Ameaça na vizinhança')
            ->assertDontSee('Maria Teste')          // nome de quem registrou
            ->assertDontSee($open->protocol);       // protocolo não é exposto
    }

    public function test_team_approves_complaints_for_the_mural_individually_and_in_bulk(): void
    {
        $a = Complaint::factory()->create(['title' => 'Buraco na estrada']);
        $b = Complaint::factory()->create(['title' => 'Lixo acumulado']);
        $sensitive = Complaint::factory()->sensitive()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.complaints.index', ['mural' => 'pendente']))->assertOk()->assertSee('Buraco na estrada');
        $this->get(route('admin.complaints.show', $a))->assertSee('Aprovar para o mural');

        $this->post(route('admin.complaints.mural', $a))->assertSessionHas('success');
        $this->assertSame($admin->id, $a->fresh()->mural_approved_by);
        $this->post(route('admin.complaints.mural', $sensitive))->assertStatus(422);

        $this->post(route('admin.complaints.bulk'), ['ids' => [$b->id, $sensitive->id], 'action' => 'mural'])->assertSessionHas('success');
        $this->assertNotNull($b->fresh()->mural_approved_at);
        $this->assertNull($sensitive->fresh()->mural_approved_at);

        auth()->logout();
        $this->get(route('community.index'))->assertSee('Buraco na estrada')->assertSee('Lixo acumulado');

        // Retirar do mural
        $this->actingAs($admin)->post(route('admin.complaints.mural', $a));
        auth()->logout();
        $this->get(route('community.index'))->assertDontSee('Buraco na estrada');
    }

    public function test_complaint_photo_is_served_reencoded_only_while_shareable(): void
    {
        $pending = Complaint::factory()->create();
        $this->get(route('mural.photo', $this->withPhoto($pending)))->assertNotFound(); // sem aprovação

        $complaint = Complaint::factory()->create(['mural_approved_at' => now()]);
        $photo = $this->withPhoto($complaint);

        $this->get(route('community.index'))->assertSee(route('mural.photo', $photo));
        $res = $this->get(route('mural.photo', $photo));
        $res->assertOk();
        $this->assertSame('image/jpeg', $res->headers->get('Content-Type'));
        $this->assertStringStartsWith("\xFF\xD8", $res->getContent()); // JPEG reprocessado (sem metadados)

        // Retirada do mural pela equipe: a foto deixa de ser servida
        $this->actingAs($this->admin())->post(route('admin.complaints.mural', $complaint))->assertRedirect();
        $this->assertNull($complaint->fresh()->mural_approved_at);
        auth()->logout();
        $this->get(route('mural.photo', $photo))->assertNotFound();

        // Assunto sensível: nunca
        $sensitive = Complaint::factory()->sensitive()->create(['mural_approved_at' => now()]);
        $this->get(route('mural.photo', $this->withPhoto($sensitive)))->assertNotFound();

        // Resolvida e sem publicação: não é mais pública
        $resolved = Complaint::factory()->create(['status' => ComplaintStatus::Resolved, 'mural_approved_at' => now()]);
        $this->get(route('mural.photo', $this->withPhoto($resolved)))->assertNotFound();
    }

    public function test_home_featured_shows_only_selected_and_uses_complaint_photo(): void
    {
        $complaint = Complaint::factory()->create(['status' => ComplaintStatus::Forwarded]);
        $photo = $this->withPhoto($complaint);
        $this->actingAs($this->admin())->post(route('admin.complaints.publish-featured', $complaint), [
            'title' => 'Falta de iluminação', 'description' => 'Rua escura há semanas.', 'reviewed' => '1',
        ])->assertSessionHas('success');
        $post = CommunityPost::firstOrFail();
        $this->assertSame(0, $post->images()->count());
        auth()->logout();

        // Card da home usa a foto da reclamação
        $this->get('/')->assertSee('Falta de iluminação')->assertSee(route('mural.photo', $photo));

        // Sem seleção, nada aparece em destaque
        $post->forceFill(['is_featured' => false])->save();
        $this->get('/')->assertDontSee('Falta de iluminação');
    }

    public function test_footer_credit_and_relative_news_image_url(): void
    {
        $this->get('/')->assertSee('Origin Hub')->assertSee('https://originhub.com.br', false);

        $news = new News(['cover_path' => 'news/capa.jpg']);
        $this->assertSame('/storage/news/capa.jpg', $news->coverUrl());
    }

    public function test_forwarding_to_several_recipients_creates_one_per_recipient(): void
    {
        $a = Recipient::create(['name' => 'Secretaria de Obras', 'type' => RecipientType::cases()[0], 'is_active' => true]);
        $b = Recipient::create(['name' => 'Câmara Municipal', 'type' => RecipientType::cases()[0], 'is_active' => true]);
        $complaint = Complaint::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.forwardings.store'), [
            'subject' => 'Iluminação', 'complaint_ids' => [$complaint->id],
        ])->assertSessionHasErrors('recipient_ids');

        $this->post(route('admin.forwardings.store'), [
            'recipient_ids' => [$a->id, $b->id], 'subject' => 'Iluminação', 'complaint_ids' => [$complaint->id],
        ])->assertRedirect(route('admin.forwardings.index'));

        $this->assertEqualsCanonicalizing([$a->id, $b->id], ForwardingBatch::pluck('recipient_id')->all());
        foreach (ForwardingBatch::all() as $batch) {
            $this->assertSame([$complaint->id], $batch->complaints()->pluck('complaints.id')->all());
        }

        // A partir de um relatório finalizado
        $report = (new Report)->forceFill(['number' => 'REL-X', 'title' => 'Relatório', 'period_start' => now()->subMonth(), 'period_end' => now(), 'status' => 'finalized', 'file_path' => 'r.pdf']);
        $report->save();
        $this->post(route('admin.reports.forward', $report), ['recipient_ids' => [$a->id, $b->id]])->assertRedirect(route('admin.forwardings.index'));
        $this->assertSame(2, ForwardingBatch::where('report_id', $report->id)->count());
    }
}
