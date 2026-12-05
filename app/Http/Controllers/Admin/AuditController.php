<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'usuario' => ['nullable', 'integer'],
            'acao' => ['nullable', 'string', 'max:60'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $logs = AuditLog::with('user')
            ->when($filters['usuario'] ?? null, fn ($q, $v) => $q->where('user_id', $v))
            ->when($filters['acao'] ?? null, fn ($q, $v) => $q->where('action', 'like', $v.'%'))
            ->when($filters['de'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v))
            ->when($filters['ate'] ?? null, fn ($q, $v) => $q->where('created_at', '<', \Illuminate\Support\Carbon::parse($v)->addDay()))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where('description', 'like', "%{$v}%"))
            ->latest('id')->paginate(40)->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'filters' => $filters,
            'users' => User::staff()->orderBy('name')->get(['id', 'name']),
            'actions' => AuditLog::query()->selectRaw('DISTINCT action')->orderBy('action')->pluck('action')
                ->map(fn ($a) => explode('.', $a)[0])->unique()->values(),
        ]);
    }
}
