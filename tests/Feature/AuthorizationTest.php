<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    public function test_guests_are_redirected_and_residents_are_forbidden_in_admin(): void
    {
        $this->get('/admin')->assertNotFound();
        $this->get('/login')->assertNotFound();
        $this->get('/register')->assertNotFound();
        $this->actingAs($this->resident())->get('/admin')->assertForbidden();
        $this->actingAs($this->resident())->get('/admin/reclamacoes')->assertForbidden();
    }

    public function test_collaborator_has_limited_access_enforced_by_backend(): void
    {
        $collab = $this->collaborator();
        $this->actingAs($collab);

        $this->get('/admin')->assertOk();
        $this->get(route('admin.complaints.index'))->assertOk();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.settings.edit'))->assertForbidden();
        $this->get(route('admin.audit.index'))->assertForbidden();
        $this->get(route('admin.categories.index'))->assertForbidden();
        // Ação direta (sem botão) também é bloqueada
        $this->post(route('admin.users.store'), ['name' => 'X', 'email' => 'x@example.com', 'role_id' => 1, 'password' => 'abc12345', 'password_confirmation' => 'abc12345'])
            ->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }

    public function test_sensitive_complaints_require_specific_permission(): void
    {
        $sensitive = Complaint::factory()->sensitive()->create();
        $normal = Complaint::factory()->create();
        $collab = $this->collaborator();

        $this->actingAs($collab)->get(route('admin.complaints.show', $sensitive))->assertForbidden();
        $this->actingAs($collab)->get(route('admin.complaints.show', $normal))->assertOk();
        $this->actingAs($collab)->get(route('admin.complaints.index'))->assertDontSee($sensitive->protocol)->assertSee($normal->protocol);

        $this->actingAs($this->admin())->get(route('admin.complaints.show', $sensitive))->assertOk();
    }

    public function test_personal_data_hidden_without_permission(): void
    {
        $complaint = Complaint::factory()->create();
        $this->actingAs($this->collaborator())->get(route('admin.complaints.show', $complaint))
            ->assertOk()->assertDontSee('Maria Teste');
        $this->actingAs($this->admin())->get(route('admin.complaints.show', $complaint))
            ->assertOk()->assertSee('Maria Teste')->assertDontSee('maria@example.com');
    }

    public function test_inactive_user_cannot_log_in_or_use_session(): void
    {
        $user = User::factory()->admin()->inactive()->create(['email' => 'inativo@example.com']);
        $this->post(route('login'), ['email' => 'inativo@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get('/admin')->assertRedirect();
    }

    public function test_permission_changes_take_effect_and_only_admin_edits_roles(): void
    {
        $collabRole = Role::bySlug(User::ROLE_COLLABORATOR);
        $admin = $this->admin();
        $settingsPerm = Permission::where('slug', 'settings.manage')->first();

        $this->actingAs($admin)->put(route('admin.roles.update', $collabRole), [
            'permissions' => [...$collabRole->permissions->pluck('id')->all(), $settingsPerm->id],
        ])->assertRedirect();

        $collab = $this->collaborator();
        $this->actingAs($collab)->get(route('admin.settings.edit'))->assertOk();

        // O perfil administrador não pode ter permissões reduzidas
        $this->actingAs($admin)->put(route('admin.roles.update', Role::bySlug(User::ROLE_ADMIN)), ['permissions' => []])->assertForbidden();
    }

    public function test_admin_cannot_deactivate_self_or_remove_last_admin(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.users.toggle', $admin))->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'role_id' => Role::bySlug(User::ROLE_RESIDENT)->id, 'is_active' => '1',
        ])->assertSessionHasErrors('role_id');
        $this->assertTrue($admin->fresh()->isAdmin());
    }
}
