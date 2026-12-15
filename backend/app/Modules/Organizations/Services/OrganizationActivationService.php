<?php

namespace App\Modules\Organizations\Services;

use App\Models\User;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrganizationActivationService
{
    public function __construct(
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function activate(
        Request $request,
        User $actor,
        string $publicId
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $publicId
        ): array {
            $actor = User::query()
                ->whereKey($actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $actor->isActive()
                    && $actor->email_verified_at !== null
                    && $actor->hasAnyRole(['admin', 'super_admin'])
                    && $actor->can('organizations.approve')
                    && $this->sessionSecurity->isValid(
                        $request,
                        $actor
                    ),
                403
            );

            $organization = DB::table('organizations')
                ->where('public_id', $publicId)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            abort_unless($organization, 404);

            $isMember = DB::table('organization_members')
                ->where(
                    'organization_id',
                    $organization->id
                )
                ->where('user_id', $actor->id)
                ->where('status', 'active')
                ->whereNull('left_at')
                ->exists();

            abort_if(
                $isMember,
                403,
                'Organization conflict of interest.'
            );

            if (!in_array(
                $organization->status,
                ['pending', 'active'],
                true
            )) {
                throw ValidationException::withMessages([
                    'organization' =>
                    'Organization cannot be activated.',
                ]);
            }

            $hasVerification = DB::table(
                'verification_requests as requests'
            )
                ->join(
                    'verification_types as types',
                    'types.id',
                    '=',
                    'requests.verification_type_id'
                )
                ->where(
                    'requests.organization_id',
                    $organization->id
                )
                ->where(
                    'types.code',
                    'organization_registration'
                )
                ->where('types.is_active', true)
                ->where('requests.status', 'approved')
                ->where(function (Builder $query): void {
                    $query->whereNull('requests.expires_at')
                        ->orWhere(
                            'requests.expires_at',
                            '>',
                            now()
                        );
                })
                ->exists();

            if (
                $organization->verification_status !== 'verified'
                || !$hasVerification
            ) {
                throw ValidationException::withMessages([
                    'verification' =>
                    'Valid organization verification is required.',
                ]);
            }

            $hasActiveOwner = DB::table(
                'organization_members as members'
            )
                ->join(
                    'users',
                    'users.id',
                    '=',
                    'members.user_id'
                )
                ->where(
                    'members.organization_id',
                    $organization->id
                )
                ->where('members.membership_role', 'owner')
                ->where('members.status', 'active')
                ->whereNull('members.left_at')
                ->where('users.status', 'active')
                ->whereNotNull('users.email_verified_at')
                ->whereNull('users.deleted_at')
                ->exists();

            if (!$hasActiveOwner) {
                throw ValidationException::withMessages([
                    'owner' =>
                    'An active verified owner is required.',
                ]);
            }

            if ($organization->status !== 'active') {
                DB::table('organizations')
                    ->where('id', $organization->id)
                    ->update([
                        'status' => 'active',
                        'updated_at' => now(),
                    ]);

                $this->securityEvents->record(
                    $request,
                    'organization.activated',
                    'high',
                    'success',
                    $actor
                );
            }

            return [
                'public_id' => $organization->public_id,
                'legal_name' => $organization->legal_name,
                'status' => 'active',
                'verification_status' => 'verified',
            ];
        }, 3);
    }
}
