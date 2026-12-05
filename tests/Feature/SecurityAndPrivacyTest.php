<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\News;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityAndPrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    public function test_news_content_is_sanitized_against_xss(): void
    {
        $this->actingAs($this->admin())->post(route('admin.news.store'), [
            'title' => 'Mutirão de limpeza',
            'summary' => 'Resumo da notícia',
            'content' => '<div>Texto <strong>importante</strong><script>alert(1)</script><a href="javascript:alert(2)" onclick="x()">link</a><img src=x onerror=alert(3)></div>',
            'status' => 'published',
        ])->assertRedirect();

        $news = News::firstOrFail();
        $this->assertStringContainsString('<strong>importante</strong>', $news->content);
        $this->assertStringNotContainsString('<script', $news->content);
        $this->assertStringNotContainsString('javascript:', $news->content);
        $this->assertStringNotContainsString('onclick', $news->content);
        $this->assertStringNotContainsString('onerror', $news->content);

        $this->post(route('logout'));
        $this->get(route('news.show', $news))->assertOk()->assertSee('Mutirão de limpeza');
    }

    public function test_user_input_is_escaped_on_public_pages(): void
    {
        $complaint = Complaint::factory()->create(['title' => '<script>alert("x")</script>Rua']);
        // Visão completa (quem registrou, no mesmo aparelho)
        $this->withSession(['tracking.complaint_ids' => [$complaint->id], 'tracking.current' => $complaint->id])
            ->get(route('tracking.show'))->assertOk()
            ->assertDontSee('<script>alert("x")</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_security_headers_are_present(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options');
    }

    public function test_csrf_protection_is_active(): void
    {
        // Sem o bypass de testes, uma requisição POST sem token é rejeitada
        $this->app['env'] = 'production';
        $middleware = new \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken($this->app, $this->app['encrypter']);
        $request = \Illuminate\Http\Request::create('/contato', 'POST', ['name' => 'x']);
        $request->setLaravelSession($this->app['session.store']);
        $this->expectException(\Illuminate\Session\TokenMismatchException::class);
        $middleware->handle($request, fn () => response('ok'));
    }

    public function test_contact_form_has_honeypot_and_time_trap(): void
    {
        $data = ['name' => 'Ana', 'email' => 'ana@example.com', 'subject' => 'Dúvida', 'message' => 'Gostaria de saber mais sobre o projeto.', 'privacy' => '1'];

        // Envio imediato (robô) é recusado
        $this->get(route('pages.contact'));
        $this->post(route('pages.contact.send'), $data)->assertSessionHasErrors('message');

        // Honeypot preenchido é recusado
        $this->get(route('pages.contact'));
        $this->travel(5)->seconds();
        $this->post(route('pages.contact.send'), $data + ['website' => 'http://spam'])->assertSessionHasErrors('website');
        $this->assertSame(0, ContactMessage::count());

        $this->get(route('pages.contact'));
        $this->travel(5)->seconds();
        $this->post(route('pages.contact.send'), $data)->assertSessionHasNoErrors();
        $this->assertSame(1, ContactMessage::count());
    }

    public function test_retention_command_purges_personal_data_of_old_closed_complaints(): void
    {
        Setting::put('retention_months', 12);
        $old = Complaint::factory()->status(ComplaintStatus::Resolved)->create();
        Complaint::whereKey($old->id)->update(['updated_at' => now()->subMonths(13)]);
        $open = Complaint::factory()->create();
        Complaint::whereKey($open->id)->update(['updated_at' => now()->subMonths(13)]);

        $this->artisan('voz:apply-retention')->assertSuccessful();

        $old->refresh();
        $this->assertNull($old->reporter_name);
        $this->assertNull($old->reporter_email);
        $this->assertNotNull($old->personal_data_purged_at);
        $this->assertSame('Poste apagado na rua principal', $old->title, 'O conteúdo do problema é preservado');
        $this->assertSame('Maria Teste', $open->fresh()->reporter_name, 'Reclamações em aberto não são afetadas');
    }

    public function test_resident_account_deletion_removes_account(): void
    {
        $user = $this->resident();
        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');
        $this->assertNull(User::withTrashed()->find($user->id));
    }

    public function test_admin_seeder_requires_environment_credentials(): void
    {
        config(['voz.admin.email' => null, 'voz.admin.password' => null]);
        $this->seed(AdminUserSeeder::class);
        $this->assertSame(0, User::count());

        config(['voz.admin.email' => 'chefe@example.com', 'voz.admin.password' => 'Senha-Forte-123', 'voz.admin.name' => 'Chefe']);
        $this->seed(AdminUserSeeder::class);
        $admin = User::where('email', 'chefe@example.com')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Senha-Forte-123', $admin->password));
    }

    public function test_forwarding_alert_command_notifies_staff_once(): void
    {
        $admin = $this->admin();
        $recipient = \App\Models\Recipient::create(['name' => 'Prefeitura', 'type' => \App\Enums\RecipientType::cases()[0], 'is_active' => true]);
        $batch = \App\Models\ForwardingBatch::forceCreate([
            'number' => 'ENC-2026-0001', 'recipient_id' => $recipient->id, 'subject' => 'Teste',
            'status' => 'sent', 'sent_at' => now()->subDays(20), 'response_due_on' => now()->subDays(2),
        ]);

        $this->artisan('voz:check-forwardings')->assertSuccessful();
        $this->artisan('voz:check-forwardings')->assertSuccessful();
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertNotNull($batch->fresh()->no_response_notified_at);
    }
}
