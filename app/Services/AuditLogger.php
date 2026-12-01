<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    /** @param array<string, mixed> $metadata */
    public function record(?User $actor, string $event, Model $subject, array $metadata = []): AuditLog
    {
        return AuditLog::create([
            'actor_id' => $actor?->id,
            'event' => $event,
            'auditable_type' => $subject->getMorphClass(),
            'auditable_id' => $subject->getKey(),
            'metadata' => $metadata,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
