<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index()
    {
        return view('admin.roles.index', [
            'roles' => Role::with('permissions')->withCount('users')->orderBy('id')->get(),
            'permissions' => Permission::orderBy('group')->orderBy('id')->get()->groupBy('group'),
        ]);
    }

    public function update(Request $request, Role $role)
    {
        // O administrador sempre possui todas as permissões (garantido também por Gate::before)
        abort_if($role->slug === User::ROLE_ADMIN, 403, 'As permissões do administrador não podem ser reduzidas.');
        abort_unless($request->user()->isAdmin(), 403, 'Somente administradores podem alterar permissões de perfis.');

        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);
        $ids = $data['permissions'] ?? [];

        // Moradores não são equipe: não recebem acesso ao painel
        if (! $role->is_staff) {
            $ids = [];
        }

        $before = $role->permissions()->pluck('slug')->all();
        $role->permissions()->sync($ids);
        $after = $role->permissions()->pluck('slug')->all();
        AuditLogger::log('role.permissions', $role, "Permissões do perfil {$role->name} alteradas", ['permissions' => $before], ['permissions' => $after]);

        return back()->with('success', "Permissões do perfil {$role->name} atualizadas.");
    }
}
