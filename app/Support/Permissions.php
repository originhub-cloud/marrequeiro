<?php

namespace App\Support;

/** Catálogo central de permissões do sistema */
class Permissions
{
    /** @return array<string, array{name:string, group:string}> */
    public static function all(): array
    {
        return [
            'admin.access' => ['name' => 'Acessar o painel administrativo', 'group' => 'Painel'],
            'complaints.view' => ['name' => 'Visualizar reclamações', 'group' => 'Reclamações'],
            'complaints.view_sensitive' => ['name' => 'Visualizar reclamações sensíveis (violência, ameaças, conflitos)', 'group' => 'Reclamações'],
            'complaints.view_personal_data' => ['name' => 'Ver identificação dos reclamantes', 'group' => 'Reclamações'],
            'complaints.update_status' => ['name' => 'Alterar status e prioridade', 'group' => 'Reclamações'],
            'complaints.assign' => ['name' => 'Atribuir responsáveis', 'group' => 'Reclamações'],
            'complaints.notes' => ['name' => 'Registrar observações internas e etiquetas', 'group' => 'Reclamações'],
            'complaints.delete' => ['name' => 'Excluir reclamações', 'group' => 'Reclamações'],
            'complaints.publish' => ['name' => 'Publicar no mural / moderar publicações', 'group' => 'Comunidade'],
            'demands.manage' => ['name' => 'Gerenciar demandas coletivas', 'group' => 'Reclamações'],
            'recipients.manage' => ['name' => 'Gerenciar destinatários', 'group' => 'Encaminhamentos'],
            'forwardings.manage' => ['name' => 'Gerenciar encaminhamentos', 'group' => 'Encaminhamentos'],
            'responses.manage' => ['name' => 'Registrar e publicar respostas', 'group' => 'Encaminhamentos'],
            'reports.manage' => ['name' => 'Criar e finalizar relatórios', 'group' => 'Relatórios'],
            'reports.restricted' => ['name' => 'Gerar relatórios restritos com identificação', 'group' => 'Relatórios'],
            'news.manage' => ['name' => 'Gerenciar notícias', 'group' => 'Comunidade'],
            'categories.manage' => ['name' => 'Gerenciar categorias', 'group' => 'Administração'],
            'users.manage' => ['name' => 'Gerenciar usuários e perfis', 'group' => 'Administração'],
            'settings.manage' => ['name' => 'Gerenciar configurações', 'group' => 'Administração'],
            'audit.view' => ['name' => 'Consultar auditoria', 'group' => 'Administração'],
            'contact.view' => ['name' => 'Ler mensagens de contato', 'group' => 'Administração'],
        ];
    }

    /** Permissões padrão do perfil Colaborador */
    public static function collaborator(): array
    {
        return [
            'admin.access', 'complaints.view', 'complaints.update_status', 'complaints.assign', 'complaints.notes',
            'demands.manage', 'forwardings.manage', 'responses.manage', 'reports.manage', 'contact.view',
        ];
    }
}
