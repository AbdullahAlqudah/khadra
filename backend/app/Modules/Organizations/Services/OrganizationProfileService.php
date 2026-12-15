<?php

namespace App\Modules\Organizations\Services;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrganizationProfileService
{
    public function __construct(
        private readonly OrganizationAccessService $access,
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function update(
        Request $request,
        User $actor,
        Organization $organization,
        array $data
    ): Organization {
        return DB::transaction(function () use (
            $request,
            $actor,
            $organization,
            $data
        ) {
            $actor = User::query()
                ->whereKey($actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            $organization = Organization::query()
                ->whereKey($organization->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $actor->email_verified_at
                && $this->sessionSecurity->isValid(
                    $request,
                    $actor
                )
                && $this->access->canManage(
                    $actor,
                    $organization
                ),
                403
            );

            $data = array_intersect_key(
                $data,
                array_flip([
                    'commercial_name',
                    'business_email',
                    'business_phone',
                ])
            );

            if ($data === []) {
                throw ValidationException::withMessages([
                    'profile' =>
                        'Provide at least one profile field.',
                ]);
            }

            $organization->forceFill($data)->save();

            $this->securityEvents->record(
                $request,
                'organization.profile.updated',
                'info',
                'success',
                $actor
            );

            return $organization;

        }, 3);
    }
}