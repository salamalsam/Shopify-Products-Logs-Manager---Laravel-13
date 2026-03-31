<?php

namespace App\Services;

use App\Models\InternalAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class InternalAuditService
{
    public function log(User $user, string $action, ?Model $subject = null, ?array $properties = null): void
    {
        InternalAuditLog::query()->create([
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'properties' => $properties,
            'ip_address' => request()?->ip(),
        ]);
    }
}
