<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->string('q')->limit(100)->toString();
        $role = $request->string('perfil')->toString();

        return view('admin.users.index', [
            'users' => User::with('role')->withCount('complaints')
                ->when($q, fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
                ->when($role, fn ($query) => $query->whereHas('role', fn ($r) => $r->where('slug', $role)))
                ->orderByDesc('is_active')->orderBy('name')->paginate(25)->withQueryString(),
            'roles' => Role::orderBy('id')->get(),
            'q' => $q,
            'role' => $role,
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true]), 'roles' => $this->assignableRoles($request->user())]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = new User(collect($data)->only(['name', 'email', 'phone', 'password'])->all());
        $user->role_id = $data['role_id'];
        $user->is_active = $data['is_active'];
        $user->email_verified_at = now();
        $user->save();
        AuditLogger::log('user.create', $user, "Usuário criado: {$user->email} ({$user->role->name})");

        return redirect()->route('admin.users.index')->with('success', 'Usuário criado. Informe a senha provisória à pessoa por um canal seguro e oriente a troca no primeiro acesso.');
    }

    public function edit(Request $request, User $user)
    {
        $this->guardAdminTarget($request->user(), $user);

        return view('admin.users.form', ['user' => $user, 'roles' => $this->assignableRoles($request->user())]);
    }

    public function update(Request $request, User $user)
    {
        $this->guardAdminTarget($request->user(), $user);
        $data = $this->validated($request, $user);
        $oldRole = $user->role?->name;

        if ($user->is($request->user()) && (int) $data['role_id'] !== (int) $user->role_id) {
            throw ValidationException::withMessages(['role_id' => 'Você não pode alterar o seu próprio perfil.']);
        }
        if ($user->is($request->user()) && ! $data['is_active']) {
            throw ValidationException::withMessages(['is_active' => 'Você não pode desativar a sua própria conta.']);
        }
        $this->guardLastAdmin($user, (int) $data['role_id'], $data['is_active']);

        $user->fill(collect($data)->only(['name', 'email', 'phone'])->all());
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->role_id = $data['role_id'];
        $user->is_active = $data['is_active'];
        $user->save();

        AuditLogger::log('user.update', $user, "Usuário atualizado: {$user->email}", ['role' => $oldRole], ['role' => $user->fresh('role')->role?->name]);

        return redirect()->route('admin.users.index')->with('success', 'Usuário atualizado.');
    }

    public function toggleActive(Request $request, User $user)
    {
        $this->guardAdminTarget($request->user(), $user);
        if ($user->is($request->user())) {
            return back()->with('error', 'Você não pode desativar a sua própria conta.');
        }
        $this->guardLastAdmin($user, (int) $user->role_id, ! $user->is_active);

        $user->is_active = ! $user->is_active;
        $user->save();
        AuditLogger::log($user->is_active ? 'user.activate' : 'user.deactivate', $user, ($user->is_active ? 'Usuário reativado: ' : 'Usuário desativado: ').$user->email);

        return back()->with('success', $user->is_active ? 'Usuário reativado.' : 'Usuário desativado. Ele não consegue mais entrar no sistema.');
    }

    protected function validated(Request $request, ?User $user = null): array
    {
        $roleIds = $this->assignableRoles($request->user())->pluck('id')->all();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'integer', Rule::in($roleIds)],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
            'is_active' => ['boolean'],
        ], [], ['name' => 'nome', 'role_id' => 'perfil', 'password' => 'senha', 'phone' => 'telefone']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    /** Apenas administradores podem conceder o perfil de administrador */
    protected function assignableRoles(User $actor)
    {
        return Role::orderBy('id')->get()->filter(fn (Role $r) => $actor->isAdmin() || $r->slug !== User::ROLE_ADMIN)->values();
    }

    /** Quem não é administrador não edita contas de administradores */
    protected function guardAdminTarget(User $actor, User $target): void
    {
        abort_if($target->isAdmin() && ! $actor->isAdmin(), 403, 'Somente administradores podem alterar contas de administradores.');
    }

    /** Impede que o sistema fique sem nenhum administrador ativo */
    protected function guardLastAdmin(User $user, int $newRoleId, bool $willBeActive): void
    {
        if (! $user->isAdmin()) {
            return;
        }
        $adminRole = Role::bySlug(User::ROLE_ADMIN);
        $stillAdmin = $newRoleId === $adminRole?->id && $willBeActive;
        if (! $stillAdmin) {
            $others = User::where('role_id', $adminRole->id)->where('is_active', true)->whereKeyNot($user->id)->count();
            if ($others === 0) {
                throw ValidationException::withMessages(['role_id' => 'Este é o único administrador ativo. Cadastre outro administrador antes.']);
            }
        }
    }
}
