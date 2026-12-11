<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class AuditLogger
{
    private const SAFE_METADATA_KEYS = [
        'status',
        'previous_status',
        'roles',
        'changed_fields',
    ];

    public function record(?User $actor, string $event, Model $subject, array $metadata = []): AuditEvent
    {
        if ($subject->getKey() === null) {
            throw new LogicException('Audit subjects must be saved before an event is recorded.');
        }

        return AuditEvent::create([
            'actor_id' => $actor?->getKey(),
            'event' => $event,
            'auditable_type' => $subject->getMorphClass(),
            'auditable_id' => (string) $subject->getKey(),
            'metadata' => array_intersect_key($metadata, array_flip(self::SAFE_METADATA_KEYS)),
        ]);
    }
}
