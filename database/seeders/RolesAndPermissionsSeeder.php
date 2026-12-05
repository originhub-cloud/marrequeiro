<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Permissions::all() as $slug => $def) {
            Permission::updateOrCreate(['slug' => $slug], ['name' => $def['name'], 'group' => $def['group']]);
        }

        $admin = Role::updateOrCreate(['slug' => User::ROLE_ADMIN], [
            'name' => 'Administrador', 'is_staff' => true,
            'description' => 'Acesso integral ao sistema.',
        ]);
        $collaborator = Role::updateOrCreate(['slug' => User::ROLE_COLLABORATOR], [
            'name' => 'Colaborador', 'is_staff' => true,
            'description' => 'Analisa reclamações, agrupa demandas, cria relatórios e registra respostas.',
        ]);
        Role::updateOrCreate(['slug' => User::ROLE_RESIDENT], [
            'name' => 'Morador', 'is_staff' => false,
            'description' => 'Registra reclamações, acompanha protocolos, apoia demandas e vota em enquetes.',
        ]);

        $admin->permissions()->sync(Permission::pluck('id'));
        // Só define as permissões padrão do colaborador na primeira execução (preserva ajustes feitos no painel)
        if ($collaborator->permissions()->count() === 0) {
            $collaborator->permissions()->sync(Permission::whereIn('slug', Permissions::collaborator())->pluck('id'));
        }
    }
}
