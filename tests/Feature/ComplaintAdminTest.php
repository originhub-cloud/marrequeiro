<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Enums\SolutionStage;
use App\Models\CommunityPost;
use App\Models\Complaint;
use App\Models\Recipient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    public function test_simplified_complaint_page_shows_only_status_actions(): void
    {
        $complaint = Complaint::factory()->create();
        $this->actingAs($this->admin())->get(route('admin.complaints.show', $complaint))->assertOk()
            ->assertSee('Encaminhada')->assertSee('Resolvida')
            ->assertDontSee('Observações internas')->assertDontSee('Etiquetas')->assertDontSee('Prioridade')
            ->assertDontSee('Publicar nas resoluções');
    }

    public function test_admin_deletes_complaint_with_its_files(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('complaints/9/a.png', $this->fakeBytes('png'));
        $complaint = Complaint::factory()->create();
        $complaint->attachments()->create(['disk' => 'local', 'path' => 'complaints/9/a.png', 'original_name' => 'a.png', 'mime_type' => 'image/png', 'type' => 'image', 'size' => 70]);

        $this->actingAs($this->admin())->delete(route('admin.complaints.destroy', $complaint))->assertRedirect(route('admin.complaints.index'));

        $this->assertSoftDeleted($complaint);
        Storage::disk('local')->assertMissing('complaints/9/a.png');
        $this->assertNull(Complaint::withTrashed()->find($complaint->id)->reporter_name);
        // Some do acompanhamento público
        $this->post(route('logout'));
        $this->post(route('tracking.lookup'), ['protocol' => $complaint->protocol])->assertSessionHasErrors('protocol');
    }

    public function test_bulk_delete_and_permission(): void
    {
        $a = Complaint::factory()->create();
        $b = Complaint::factory()->create();

        // Colaborador não tem a permissão de excluir
        $this->actingAs($this->collaborator())->delete(route('admin.complaints.destroy', $a))->assertForbidden();

        $this->actingAs($this->admin())->post(route('admin.complaints.bulk'), ['ids' => [$a->id, $b->id], 'action' => 'delete'])->assertRedirect();
        $this->assertSame(0, Complaint::count());
    }

    public function test_resolved_complaint_is_published_straight_to_results(): void
    {
        $complaint = Complaint::factory()->create(['status' => ComplaintStatus::Forwarded]);
        $admin = $this->admin();

        // Ainda não resolvida: não pode publicar
        $this->actingAs($admin)->post(route('admin.complaints.publish-result', $complaint), ['title' => 'X', 'description' => 'Y', 'reviewed' => '1'])->assertStatus(422);

        $this->post(route('admin.complaints.status', $complaint), ['status' => 'resolved'])->assertRedirect();
        $this->get(route('admin.complaints.show', $complaint))->assertSee('Publicar nas resoluções');

        // Sem confirmar a revisão de dados pessoais, não publica
        $this->post(route('admin.complaints.publish-result', $complaint), ['title' => 'Rua iluminada', 'description' => 'Lâmpadas queimadas na rua principal.'])
            ->assertSessionHasErrors('reviewed');

        $this->post(route('admin.complaints.publish-result', $complaint), [
            'title' => 'Rua iluminada', 'description' => 'Lâmpadas queimadas na rua principal.',
            'solution_description' => 'A prefeitura trocou as lâmpadas.', 'reviewed' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $post = CommunityPost::firstOrFail();
        $this->assertTrue($post->is_published);
        $this->assertSame(SolutionStage::Verified, $post->solution_stage);
        $this->assertSame($complaint->id, $post->complaint_id);

        $this->post(route('logout'));
        $this->get(route('results.index'))->assertOk()->assertSee('Rua iluminada')->assertDontSee('Maria Teste');
    }

    public function test_publish_on_home_puts_complaint_in_featured_demands_then_becomes_result(): void
    {
        $complaint = Complaint::factory()->create(['status' => ComplaintStatus::Forwarded]);
        $this->actingAs($this->admin())->get(route('admin.complaints.show', $complaint))->assertSee('Publicar na página inicial');

        $this->post(route('admin.complaints.publish-featured', $complaint), ['title' => 'Falta de água', 'description' => 'Bairro sem água há 3 dias.'])
            ->assertSessionHasErrors('reviewed');
        $this->post(route('admin.complaints.publish-featured', $complaint), ['title' => 'Falta de água', 'description' => 'Bairro sem água há 3 dias.', 'reviewed' => '1'])
            ->assertSessionHas('success');

        $post = CommunityPost::firstOrFail();
        $this->assertTrue($post->is_featured && $post->is_published);
        $this->get('/')->assertSee('Falta de água');

        // Resolvida: a mesma publicação vira resultado
        $this->post(route('admin.complaints.status', $complaint), ['status' => 'resolved']);
        $this->post(route('admin.complaints.publish-result', $complaint), ['title' => 'Água normalizada', 'description' => 'Bairro sem água há 3 dias.', 'reviewed' => '1'])
            ->assertSessionHas('success');
        $this->assertSame(1, CommunityPost::count());
        $post->refresh();
        $this->assertSame(SolutionStage::Verified, $post->solution_stage);
        $this->assertFalse($post->is_featured);
    }

    public function test_complaint_photos_go_to_the_home_card_only_when_chosen(): void
    {
        Storage::disk('local')->put('complaints/1/a.png', $this->fakeBytes('png'));
        $complaint = Complaint::factory()->create(['status' => ComplaintStatus::Forwarded]);
        $complaint->attachments()->create(['disk' => 'local', 'path' => 'complaints/1/a.png', 'original_name' => 'a.png', 'mime_type' => 'image/png', 'type' => 'image', 'size' => 70]);
        $form = ['title' => 'Buraco na rua', 'description' => 'Buraco grande na rua principal.', 'reviewed' => '1'];

        // Sem marcar a opção, nenhuma foto é publicada
        $this->actingAs($this->admin())->post(route('admin.complaints.publish-featured', $complaint), $form)->assertSessionHas('success');
        $post = CommunityPost::firstOrFail();
        $this->assertSame(0, $post->images()->count());

        // Depois, a equipe decide exibir as fotos na publicação existente
        $this->post(route('admin.complaints.publish-images', $complaint))->assertSessionHas('success');
        $this->assertSame(1, $post->images()->count());
        $this->post(route('admin.complaints.publish-images', $complaint));
        $this->assertSame(1, $post->images()->count(), 'Não duplica as fotos');
    }

    public function test_report_form_defaults_to_current_month(): void
    {
        $this->actingAs($this->admin())->get(route('admin.reports.create'))->assertOk()
            ->assertSee(now()->startOfMonth()->toDateString())->assertSee(now()->endOfMonth()->toDateString());
    }

    public function test_recipient_registration_only_asks_name_whatsapp_and_email(): void
    {
        $this->actingAs($this->admin())->get(route('admin.recipients.create'))->assertOk()
            ->assertSee('WhatsApp')->assertDontSee('Endereço')->assertDontSee('Competência');

        $this->post(route('admin.recipients.store'), ['name' => 'Prefeitura', 'phone' => '(77) 99999-0000', 'email' => 'contato@prefeitura.gov.br'])
            ->assertRedirect(route('admin.recipients.index'));
        $r = Recipient::firstOrFail();
        $this->assertSame('(77) 99999-0000', $r->phone);
        $this->assertTrue($r->is_active);

        $this->post(route('admin.recipients.store'), ['name' => 'X', 'phone' => 'abc'])->assertSessionHasErrors('phone');
    }
}
