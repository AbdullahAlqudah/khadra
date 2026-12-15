<?php

namespace App\Modules\Partners\Services;

use App\Models\User;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Modules\Identity\Verification\Services\ExpertEligibilityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PartnerActivationService
{
    public function __construct(
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents,
        private readonly ExpertEligibilityService $expertEligibility
    ) {}

    public function activatePartner(
        Request $request,
        User $actor,
        string $publicId
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $publicId
        ): array {
            $actor = $this->authorizeActor($request, $actor);

            $partner = $this->lockPartner($publicId);

            $this->preventConflictOfInterest($actor, $partner);

            $this->ensureOwnerEligible($partner);

            if (
                $partner->verification_status !== 'verified'
                || !$this->hasValidVerification(
                    'partner_id',
                    $partner->id,
                    'partner_verification'
                )
            ) {
                throw ValidationException::withMessages([
                    'partner' =>
                        'Partner verification is required.',
                ]);
            }

            if (!in_array(
                $partner->status,
                ['pending', 'active'],
                true
            )) {
                throw ValidationException::withMessages([
                    'partner' =>
                        'Partner cannot be activated.',
                ]);
            }

            DB::table('partners')
                ->where('id', $partner->id)
                ->update([
                    'status' => 'active',
                    'updated_at' => now(),
                ]);

            $this->securityEvents->record(
                $request,
                'partner.activated',
                'high',
                'success',
                $actor
            );

            return [
                'public_id' => $partner->public_id,
                'status' => 'active',
                'verification_status' => 'verified',
            ];

        }, 3);
    }

    public function activateActivity(
        Request $request,
        User $actor,
        string $partnerPublicId,
        string $activityPublicId
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $partnerPublicId,
            $activityPublicId
        ): array {
            $actor = $this->authorizeActor($request, $actor);

            $partner = $this->lockPartner($partnerPublicId);

            $this->preventConflictOfInterest($actor, $partner);

            $this->ensureOwnerEligible($partner);

            abort_unless(
                $partner->status === 'active'
                && $partner->verification_status === 'verified'
                && $this->hasValidVerification(
                    'partner_id',
                    $partner->id,
                    'partner_verification'
                ),
                422,
                'Partner must be active and verified.'
            );

            $activity = DB::table(
                'partner_activities as partner_activity'
            )
                ->join(
                    'activities',
                    'activities.id',
                    '=',
                    'partner_activity.activity_id'
                )
                ->where(
                    'partner_activity.partner_id',
                    $partner->id
                )
                ->where(
                    'partner_activity.public_id',
                    $activityPublicId
                )
                ->where('activities.is_active', true)
                ->select([
                    'partner_activity.*',
                    'activities.code as activity_code',
                ])
                ->lockForUpdate()
                ->first();

            abort_unless($activity, 404);

            abort_unless(
                in_array(
                    $activity->status,
                    ['inactive', 'active'],
                    true
                )
                && $activity->suspended_at === null,
                422,
                'Activity cannot be activated.'
            );

            $verificationType = match (
                $activity->activity_code
            ) {
                'supplier' => 'supplier_license',
                'nursery' => 'nursery_license',
                'service_provider' => 'service_provider_license',
                'marketplace_seller' => 'marketplace_seller_verification',
                'agricultural_expert' => 'agricultural_expert_verification',
                default => null,
            };

            abort_unless(
                $verificationType !== null
                && $activity->verification_status === 'verified'
                && $this->hasValidVerification(
                    'partner_activity_id',
                    $activity->id,
                    $verificationType
                ),
                422,
                'Activity verification is required.'
            );

            $requiresLicense = in_array(
                $activity->activity_code,
                [
                    'supplier',
                    'nursery',
                    'service_provider',
                ],
                true
            );

            if (
                $requiresLicense
                && $activity->license_expires_at === null
            ) {
                throw ValidationException::withMessages([
                    'license' => 'A valid license is required.',
                ]);
            }

            if (
                $activity->license_expires_at !== null
                && substr(
                    (string) $activity->license_expires_at,
                    0,
                    10
                ) < now()->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'license' => 'Activity license has expired.',
                ]);
            }

            if (
                $activity->activity_code === 'agricultural_expert'
            ) {
                $expert = $partner->user_id !== null
                    ? User::query()->find($partner->user_id)
                    : null;

                if (
                    !$expert
                    || !$this->expertEligibility->isEligible($expert)
                ) {
                    throw ValidationException::withMessages([
                        'expert' =>
                            'An approved individual expert is required.',
                    ]);
                }
            }

            DB::table('partner_activities')
                ->where('id', $activity->id)
                ->update([
                    'status' => 'active',
                    'approval_status' => 'approved',
                    'approved_by_user_id' => $actor->id,
                    'approved_at' => now(),
                    'updated_at' => now(),
                ]);

            $this->securityEvents->record(
                $request,
                'partner.activity.activated',
                'high',
                'success',
                $actor
            );

            return [
                'public_id' => $activity->public_id,
                'activity_code' => $activity->activity_code,
                'status' => 'active',
                'approval_status' => 'approved',
                'verification_status' => 'verified',
            ];

        }, 3);
    }

    private function authorizeActor(
        Request $request,
        User $actor
    ): User {
        $actor = User::query()
            ->whereKey($actor->id)
            ->lockForUpdate()
            ->firstOrFail();

        abort_unless(
            $actor->isActive()
            && $actor->email_verified_at !== null
            && $actor->hasAnyRole(['admin', 'super_admin'])
            && $actor->can('partners.approve')
            && $this->sessionSecurity->isValid(
                $request,
                $actor
            ),
            403
        );

        return $actor;
    }

    private function lockPartner(
        string $publicId
    ): object {
        $snapshot = DB::table('partners')
            ->where('public_id', $publicId)
            ->first();

        abort_unless($snapshot, 404);

        if ($snapshot->organization_id !== null) {
            DB::table('organizations')
                ->where('id', $snapshot->organization_id)
                ->lockForUpdate()
                ->first();
        }

        $partner = DB::table('partners')
            ->where('id', $snapshot->id)
            ->lockForUpdate()
            ->first();

        abort_unless($partner, 404);

        return $partner;
    }

    private function preventConflictOfInterest(
        User $actor,
        object $partner
    ): void {
        abort_if(
            $partner->user_id !== null
            && (int) $partner->user_id === (int) $actor->id,
            403,
            'Self-approval is prohibited.'
        );

        if ($partner->organization_id !== null) {
            $isMember = DB::table('organization_members')
                ->where(
                    'organization_id',
                    $partner->organization_id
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
        }
    }

    private function ensureOwnerEligible(
        object $partner
    ): void {
        if ($partner->user_id !== null) {
            $owner = User::query()->find($partner->user_id);

            abort_unless(
                $owner
                && $owner->isActive()
                && $owner->email_verified_at !== null,
                422,
                'Partner owner is not eligible.'
            );

            return;
        }

        abort_unless(
            $partner->organization_id !== null,
            422
        );

        $organization = DB::table('organizations')
            ->where('id', $partner->organization_id)
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->where('verification_status', 'verified')
            ->exists();

        abort_unless(
            $organization
            && $this->hasValidVerification(
                'organization_id',
                $partner->organization_id,
                'organization_registration'
            ),
            422,
            'Organization must be active and verified.'
        );
    }

    private function hasValidVerification(
        string $targetColumn,
        int $targetId,
        string $type
    ): bool {
        return DB::table('verification_requests as requests')
            ->join(
                'verification_types as types',
                'types.id',
                '=',
                'requests.verification_type_id'
            )
            ->where("requests.{$targetColumn}", $targetId)
            ->where('types.code', $type)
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
    }
}