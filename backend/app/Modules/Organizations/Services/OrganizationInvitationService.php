<?php

namespace App\Modules\Organizations\Services;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Organizations\Notifications\OrganizationInvitationNotification;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrganizationInvitationService
{
    public function __construct(
        private readonly OrganizationAccessService $access,
        private readonly SecurityEventService $securityEvents,
        private readonly SessionSecurityService $sessionSecurity
    ) {}

    public function invite(
        Request $request,
        User $actor,
        Organization $organization,
        string $email
    ): OrganizationInvitation {
        $email = strtolower(trim($email));

        $token = bin2hex(random_bytes(32));

        $invitation = DB::transaction(function () use (
            $request,
            $actor,
            $organization,
            $email,
            $token
        ) {
            $actor = User::query()
                ->whereKey($actor->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $organization = Organization::query()
                ->whereKey($organization->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $this->sessionSecurity->isValid($request, $actor)
                && $this->access->canManage($actor, $organization),
                403
            );

            $existingMember = OrganizationMember::query()
                ->where('organization_id', $organization->id)
                ->where('status', 'active')
                ->whereIn('user_id', User::query()
                    ->select('id')
                    ->where('email', $email))
                ->exists();

            if ($existingMember) {
                throw ValidationException::withMessages([
                    'email' => 'This user is already a member.',
                ]);
            }

            OrganizationInvitation::query()
                ->where('organization_id', $organization->id)
                ->where('email', $email)
                ->where('status', 'pending')
                ->where('expires_at', '<=', now())
                ->update([
                    'status' => 'expired',
                ]);

            $pendingInvitation = OrganizationInvitation::query()
                ->where('organization_id', $organization->id)
                ->where('email', $email)
                ->where('status', 'pending')
                ->exists();

            if ($pendingInvitation) {
                throw ValidationException::withMessages([
                    'email' => 'A pending invitation already exists.',
                ]);
            }

            $invitation = new OrganizationInvitation();

            $invitation->forceFill([
                'public_id' => (string) Str::ulid(),

                'organization_id' => $organization->id,

                'invited_by_user_id' => $actor->id,

                'email' => $email,

                'token_hash' => hash('sha256', $token),

                'status' => 'pending',

                'expires_at' => now()->addHours(72),
            ])->save();

            $this->securityEvents->record(
                $request,
                'organization.invitation.created',
                'info',
                'success',
                $actor
            );

            return $invitation;

        }, 3);

        try {
            Notification::route('mail', $email)
                ->notify(
                    new OrganizationInvitationNotification(
                        $organization->legal_name,
                        $token
                    )
                );
        } catch (Throwable $exception) {
            report($exception);

            OrganizationInvitation::query()
                ->whereKey($invitation->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'revoked',
                    'revoked_at' => now(),
                ]);

            throw ValidationException::withMessages([
                'email' => 'Unable to send invitation. Please try again.',
            ]);
        }

        return $invitation;
    }

    public function accept(
        Request $request,
        User $user,
        string $token
    ): OrganizationMember {
        $tokenHash = hash('sha256', $token);

        return DB::transaction(function () use (
            $request,
            $user,
            $tokenHash
        ) {
            $user = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $user->isActive()
                && $user->email_verified_at
                && $this->sessionSecurity->isValid($request, $user),
                403
            );

            $organizationId = OrganizationInvitation::query()
                ->where('token_hash', $tokenHash)
                ->value('organization_id');

            if (!$organizationId) {
                $this->invalidInvitation();
            }

            $organization = Organization::query()
                ->whereKey($organizationId)
                ->lockForUpdate()
                ->first();

            if (
                !$organization ||
                !in_array(
                    $organization->status,
                    ['active', 'pending'],
                    true
                )
            ) {
                $this->invalidInvitation();
            }

            $invitation = OrganizationInvitation::query()
                ->where('token_hash', $tokenHash)
                ->where('organization_id', $organization->id)
                ->lockForUpdate()
                ->first();

            if (
                !$invitation ||
                $invitation->status !== 'pending' ||
                $invitation->expires_at <= now() ||
                strtolower($invitation->email)
                    !== strtolower($user->email)
            ) {
                $this->invalidInvitation();
            }

            $membership = OrganizationMember::query()
                ->where('organization_id', $organization->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($membership?->status === 'active') {
                throw ValidationException::withMessages([
                    'token' => 'You are already a member.',
                ]);
            }

            $membership ??= new OrganizationMember();

            $membership->forceFill([
                'organization_id' => $organization->id,

                'user_id' => $user->id,

                'invited_by_user_id' =>
                    $invitation->invited_by_user_id,

                'status' => 'active',

                'membership_role' => 'member',

                'joined_at' => now(),

                'left_at' => null,
            ])->save();

            $invitation->forceFill([
                'status' => 'accepted',

                'accepted_by_user_id' => $user->id,

                'accepted_at' => now(),
            ])->save();

            $this->securityEvents->record(
                $request,
                'organization.invitation.accepted',
                'info',
                'success',
                $user
            );

            return $membership;

        }, 3);
    }

    public function revoke(
        Request $request,
        User $actor,
        Organization $organization,
        string $invitationPublicId
    ): void {
        DB::transaction(function () use (
            $request,
            $actor,
            $organization,
            $invitationPublicId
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
                $this->sessionSecurity->isValid($request, $actor)
                && $this->access->canManage($actor, $organization),
                403
            );

            $invitation = OrganizationInvitation::query()
                ->where('organization_id', $organization->id)
                ->where('public_id', $invitationPublicId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($invitation->status !== 'pending') {
                throw ValidationException::withMessages([
                    'invitation' => 'Only pending invitations can be revoked.',
                ]);
            }

            $invitation->forceFill([
                'status' => 'revoked',
                'revoked_at' => now(),
            ])->save();

            $this->securityEvents->record(
                $request,
                'organization.invitation.revoked',
                'info',
                'success',
                $actor
            );

        }, 3);
    }

    private function invalidInvitation(): never
    {
        throw ValidationException::withMessages([
            'token' => 'The invitation is invalid or expired.',
        ]);
    }
}