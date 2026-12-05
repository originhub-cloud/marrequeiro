<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Models\AuditLog;
use App\Models\CollectiveDemand;
use App\Models\Complaint;
use App\Notifications\ComplaintStatusChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ComplaintManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    public function test_status_change_creates_history_audit_and_notifies_resident(): void
    {
        Notification::fake();
        $resident = $this->resident();
        $complaint = Complaint::factory()->create(['user_id' => $resident->id]);

        $this->actingAs($this->admin())->post(route('admin.complaints.status', $complaint), [
            'status' => ComplaintStatus::InAnalysis->value, 'note' => 'Equipe verificando no local.', 'is_public' => '1',
        ])->assertRedirect();

        $this->assertSame(ComplaintStatus::InAnalysis, $complaint->fresh()->status);
        $this->assertDatabaseHas('complaint_histories', ['complaint_id' => $complaint->id, 'to_status' => 'in_analysis', 'is_public' => true]);
        $this->assertTrue(AuditLog::where('action', 'like', 'complaint.%')->exists());
        Notification::assertSentTo($resident, ComplaintStatusChangedNotification::class);
    }

    public function test_internal_notes_are_never_shown_to_the_public(): void
    {
        $complaint = Complaint::factory()->create();
        $this->actingAs($this->admin())->post(route('admin.complaints.notes', $complaint), ['body' => 'Nota interna confidencial'])->assertRedirect();
        $this->assertDatabaseHas('complaint_internal_notes', ['complaint_id' => $complaint->id]);

        $this->post(route('logout'));
        $this->post(route('tracking.lookup'), ['protocol' => $complaint->protocol]);
        $this->get(route('tracking.show'))->assertOk()->assertDontSee('Nota interna confidencial');
    }

    public function test_bulk_grouping_into_collective_demand(): void
    {
        $complaints = Complaint::factory()->count(3)->create();
        $admin = $this->admin();
        $ids = $complaints->pluck('id')->all();
        $this->actingAs($admin)->post(route('admin.complaints.bulk'), ['ids' => $ids, 'action' => 'new_demand'])
            ->assertRedirect(route('admin.demands.create', ['ids' => implode(',', $ids)]));
        $this->get(route('admin.demands.create', ['ids' => implode(',', $ids)]))->assertOk()->assertSee($complaints[0]->protocol);
        $this->post(route('admin.demands.store'), [
            'title' => 'Iluminação precária no Centro', 'description' => 'Vários postes apagados na região central.',
            'complaint_category_id' => $complaints[0]->complaint_category_id, 'region' => 'Centro',
            'affected_residents' => 50, 'priority' => 'high', 'status' => 'organizing', 'complaint_ids' => $ids,
        ])->assertRedirect();

        $demand = CollectiveDemand::first();
        $this->assertNotNull($demand);
        $this->assertSame(3, $demand->complaints()->count());
        $this->assertMatchesRegularExpression('/^DC-\d{4}-\d{4}$/', $demand->code);
    }

    public function test_filters_and_search_work(): void
    {
        Complaint::factory()->create(['title' => 'Lixo acumulado na praça', 'region' => 'Centro']);
        Complaint::factory()->create(['title' => 'Falta de água', 'region' => 'Vila Nova', 'status' => ComplaintStatus::Resolved]);

        $this->actingAs($this->admin());
        $this->get(route('admin.complaints.index', ['q' => 'Lixo']))->assertSee('Lixo acumulado')->assertDontSee('Falta de água');
        $this->get(route('admin.complaints.index', ['status' => 'resolved']))->assertSee('Falta de água')->assertDontSee('Lixo acumulado');
        $this->get(route('admin.complaints.index', ['regiao' => 'Vila Nova']))->assertSee('Falta de água');
    }
}
