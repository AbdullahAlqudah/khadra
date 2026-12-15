<?php

namespace App\Shared\Services\Security;

use App\Models\User;
use App\Shared\Models\Security\SecurityEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SecurityEventService
{
    public function record(
        Request $request,
        string $eventType,
        string $severity,
        string $outcome,
        ?User $user = null
    ): SecurityEvent {
        $event = new SecurityEvent();

        $event->forceFill([
            'public_id' => (string) Str::ulid(),
            'user_id' => $user?->getKey(),
            'event_type' => $eventType,
            'severity' => $severity,
            'outcome' => $outcome,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit(
                $request->userAgent() ?? '',
                1000,
                ''
            ),
            'created_at' => now(),
        ]);

        $event->save();

        return $event;
    }
}