<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    protected const GROUPS = [
        'contact' => 'Contato público',
        'reports' => 'Relatórios e encaminhamentos',
        'privacy' => 'Privacidade (LGPD)',
        'general' => 'Geral',
    ];

    protected const RULES = [
        'contact_email' => ['nullable', 'email', 'max:255'],
        'contact_phone' => ['nullable', 'string', 'max:30'],
        'instagram_url' => ['nullable', 'url:https', 'max:255'],
        'contact_address' => ['nullable', 'string', 'max:255'],
        'weekly_report_enabled' => ['boolean'],
        'weekly_report_day' => ['required', 'integer', 'between:1,7'],
        'weekly_report_time' => ['required', 'date_format:H:i'],
        'forwarding_response_days' => ['required', 'integer', 'between:1,180'],
        'retention_months' => ['required', 'integer', 'between:6,120'],
    ];

    public function edit()
    {
        $settings = Setting::orderBy('id')->get()->groupBy('group');

        return view('admin.settings.edit', ['groups' => self::GROUPS, 'settings' => $settings]);
    }

    public function update(Request $request)
    {
        $settings = Setting::all()->keyBy('key');
        $rules = [];
        foreach ($settings as $key => $s) {
            $rules[$key] = self::RULES[$key] ?? ['nullable', 'string', 'max:1000'];
        }
        $data = $request->validate($rules, [], $settings->mapWithKeys(fn ($s) => [$s->key => mb_strtolower($s->label)])->all());

        $changed = [];
        foreach ($settings as $key => $s) {
            $value = $s->type === 'boolean' ? ($request->boolean($key) ? '1' : '0') : ($data[$key] ?? null);
            if ((string) $s->value !== (string) $value) {
                $changed[$key] = ['from' => $s->value, 'to' => $value];
                $s->update(['value' => $value]);
            }
        }
        if ($changed) {
            AuditLogger::log('settings.update', null, 'Configurações alteradas: '.implode(', ', array_keys($changed)),
                array_map(fn ($c) => $c['from'], $changed), array_map(fn ($c) => $c['to'], $changed));
        }

        return back()->with('success', $changed ? 'Configurações salvas.' : 'Nenhuma alteração.');
    }
}
