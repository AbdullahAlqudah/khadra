<?php

namespace App\Shared\Services\Authorization;

use App\Models\User;

class WorkspaceContextService
{
    public function __construct(
        private readonly WorkspaceDiscoveryService $discovery
    ) {}

    public function resolve(
        User $actor,
        string $key,
        ?string $requiredType = null,
        bool $requireOperational = false
    ): array {
        abort_unless(
            $actor->isActive()
            && $actor->email_verified_at !== null,
            403
        );

        abort_unless(
            preg_match(
                '/^(?:(customer|partner|employee):(?i:[0-9A-HJKMNP-TV-Z]{26})|admin:global)$/D',
                $key
            ) === 1,
            422,
            'Invalid workspace key.'
        );

        $result = $this->discovery->discover($actor);

        $workspace = collect($result['workspaces'])
            ->first(fn (array $workspace) => strcasecmp($workspace['key'], $key) === 0);

        abort_unless(
            $workspace,
            404,
            'Workspace is unavailable.'
        );

        if ($requiredType !== null) {
            abort_unless(
                $workspace['type'] === $requiredType,
                403,
                'Incorrect workspace type.'
            );
        }

        if ($requireOperational) {
            abort_unless(
                $workspace['operational'] === true,
                403,
                'Workspace is not operational.'
            );
        }

        return $workspace;
    }
}
