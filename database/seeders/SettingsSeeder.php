<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['contact_email', null, 'string', 'contact', 'E-mail de contato público', 'Exibido no rodapé e na página de contato.'],
            ['contact_phone', null, 'string', 'contact', 'Telefone / WhatsApp de contato', null],
            ['instagram_url', null, 'string', 'contact', 'Endereço do Instagram', 'URL completa, ex.: https://instagram.com/vozdomarrequeiro'],
            ['contact_address', null, 'string', 'contact', 'Endereço / ponto de atendimento', null],

            ['weekly_report_enabled', '1', 'boolean', 'reports', 'Gerar relatório semanal automaticamente', 'Gera um RASCUNHO toda semana para revisão. Nada é enviado a terceiros automaticamente.'],
            ['weekly_report_day', '1', 'integer', 'reports', 'Dia da geração automática', '1 = segunda-feira … 7 = domingo.'],
            ['weekly_report_time', '07:00', 'string', 'reports', 'Horário da geração automática', 'Formato HH:MM.'],
            ['forwarding_response_days', '15', 'integer', 'reports', 'Prazo padrão para resposta (dias)', 'Após o prazo, a equipe é alertada sobre encaminhamentos sem resposta.'],

            ['retention_months', '24', 'integer', 'privacy', 'Retenção de dados pessoais (meses)', 'Após esse prazo, os dados de identificação de reclamações encerradas/arquivadas são removidos automaticamente.'],
        ];

        foreach ($settings as [$key, $value, $type, $group, $label, $help]) {
            Setting::firstOrCreate(['key' => $key], compact('value', 'type', 'group', 'label', 'help'));
        }
    }
}
