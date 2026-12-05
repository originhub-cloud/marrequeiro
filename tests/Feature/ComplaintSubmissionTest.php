<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\ComplaintCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        Storage::fake('local');
        Storage::fake('public');
    }

    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Buraco grande na rua',
            'complaint_category_id' => ComplaintCategory::where('is_sensitive', false)->value('id'),
            'description' => 'Há um buraco grande no meio da rua que já causou acidentes com motos.',
            'frequency' => 'permanent',
            'is_anonymous' => '0',
            'reporter_name' => 'João da Silva',
            'terms' => '1',
        ], $overrides);
    }

    public function test_identified_complaint_is_registered_with_protocol_key_and_private_evidence(): void
    {
        $response = $this->post(route('complaints.store'), $this->payload([
            'attachments' => [
                UploadedFile::fake()->createWithContent('foto.png', $this->fakeBytes('png')),
                UploadedFile::fake()->createWithContent('doc.pdf', $this->fakeBytes('pdf')),
                UploadedFile::fake()->createWithContent('video.mp4', $this->fakeBytes('mp4')),
                UploadedFile::fake()->createWithContent('audio.mp3', $this->fakeBytes('mp3')),
            ],
        ]));

        $response->assertRedirect(route('complaints.success'));
        $receipt = session('complaint_receipt');
        $this->assertSame('01-'.now()->format('m-y'), $receipt['protocol']);

        $complaint = Complaint::where('protocol', $receipt['protocol'])->firstOrFail();
        // Dados pessoais criptografados em repouso
        $raw = DB::table('complaints')->where('id', $complaint->id)->first();
        $this->assertStringNotContainsString('João', (string) $raw->reporter_name);
        $this->assertSame('João da Silva', $complaint->reporter_name);

        $this->assertCount(4, $complaint->attachments);
        $this->assertEqualsCanonicalizing(['image', 'document', 'video', 'audio'], $complaint->attachments->pluck('type')->all());
        foreach ($complaint->attachments as $a) {
            Storage::disk('local')->assertExists($a->path);
            $this->assertStringNotContainsString('foto', $a->path, 'Nome do arquivo deve ser aleatório');
        }
        $this->assertSame(0, count(Storage::disk('public')->allFiles()), 'Evidências nunca vão para o disco público');

        $this->get(route('complaints.success'))->assertOk()->assertSee($receipt['protocol'])->assertDontSee('Imprimir');
    }

    public function test_anonymous_complaint_stores_no_personal_data(): void
    {
        $user = $this->resident();
        $this->actingAs($user)->post(route('complaints.store'), $this->payload([
            'is_anonymous' => '1',
            'reporter_name' => 'Não deve ser salvo',
        ]))->assertRedirect(route('complaints.success'));

        $complaint = Complaint::latest('id')->first();
        $this->assertTrue($complaint->is_anonymous);
        $this->assertNull($complaint->reporter_name);
        $this->assertNull($complaint->reporter_email);
        $this->assertNull($complaint->user_id, 'Reclamação anônima não é vinculada à conta');
    }

    public function test_category_is_optional_and_location_is_not_required(): void
    {
        $this->post(route('complaints.store'), $this->payload(['complaint_category_id' => '']))
            ->assertRedirect(route('complaints.success'));

        $complaint = Complaint::latest('id')->first();
        $this->assertNull($complaint->complaint_category_id);
        $this->assertNull($complaint->street);
        $this->assertNull($complaint->region);
        $this->assertSame('Sem categoria', $complaint->category->name);
        $this->get(route('tracking.show'))->assertOk();
    }

    public function test_identified_complaint_only_asks_for_the_name(): void
    {
        $this->post(route('complaints.store'), $this->payload([
            'reporter_phone' => '(63) 98888-7777',
            'reporter_email' => 'joao@example.com',
        ]))->assertRedirect(route('complaints.success'));

        $complaint = Complaint::latest('id')->first();
        $this->assertSame('João da Silva', $complaint->reporter_name);
        $this->assertNull($complaint->reporter_phone, 'Campos fora do formulário são ignorados');
        $this->assertNull($complaint->reporter_email);
    }

    public function test_required_fields_and_terms_are_validated(): void
    {
        $this->post(route('complaints.store'), $this->payload(['terms' => null, 'title' => '', 'reporter_name' => '']))
            ->assertSessionHasErrors(['terms', 'title', 'reporter_name']);
        $this->assertSame(0, Complaint::count());
    }

    public function test_disguised_and_dangerous_files_are_rejected(): void
    {
        $cases = [
            UploadedFile::fake()->createWithContent('foto.jpg', $this->fakeBytes('exe')),
            UploadedFile::fake()->createWithContent('foto.png', $this->fakeBytes('php')),
            UploadedFile::fake()->createWithContent('script.php', $this->fakeBytes('php')),
            UploadedFile::fake()->createWithContent('doc.pdf', $this->fakeBytes('pdf_js')),
        ];
        // Isola a validação de arquivos do limite de envios por minuto
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        foreach ($cases as $file) {
            $this->post(route('complaints.store'), $this->payload(['attachments' => [$file]]))->assertSessionHasErrors();
        }
        $this->assertSame(0, Complaint::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_sensitive_category_marks_complaint_as_sensitive(): void
    {
        $this->post(route('complaints.store'), $this->payload([
            'complaint_category_id' => ComplaintCategory::where('is_sensitive', true)->value('id'),
        ]));
        $this->assertTrue(Complaint::latest('id')->first()->is_sensitive);
    }

    public function test_submission_is_rate_limited(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('complaints.store'), $this->payload());
        }
        $this->post(route('complaints.store'), $this->payload())->assertStatus(429);
        $this->assertSame(3, Complaint::count());
    }
}
