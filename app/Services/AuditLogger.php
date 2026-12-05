<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Registro de auditoria das ações administrativas.
 * Nunca registre dados pessoais em claro nos valores auditados.
 */
class AuditLogger
{
    protected const REDACT = ['password', 'remember_token', 'access_key_hash', 'reporter_name', 'reporter_phone', 'reporter_email', 'ip_hash'];

    public static function log(string $action, ?Model $model = null, ?string $description = null, array $old = [], array $new = []): AuditLog
    {
        return AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'auditable_type' => $model?->getMorphClass(),
            'auditable_id' => $model?->getKey(),
            'description' => $description ? mb_substr($description, 0, 500) : null,
            'old_values' => self::clean($old) ?: null,
            'new_values' => self::clean($new) ?: null,
            'ip_address' => app()->runningInConsole() ? null : Request::ip(),
            'user_agent' => app()->runningInConsole() ? 'console' : mb_substr((string) Request::userAgent(), 0, 255),
        ]);
    }

    protected static function clean(array $values): array
    {
        foreach ($values as $key => $value) {
            if (in_array($key, self::REDACT, true)) {
                $values[$key] = '[protegido]';
            } elseif ($value instanceof \BackedEnum) {
                $values[$key] = $value->value;
            } elseif ($value instanceof \DateTimeInterface) {
                $values[$key] = $value->format('Y-m-d H:i:s');
            }
        }

        return $values;
    }
}
