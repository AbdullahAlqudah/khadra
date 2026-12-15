<?php

namespace App\Modules\Identity\Verification\Services;

use App\Models\User;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpertApprovalService
{
    public function __construct(
        private readonly ExpertEligibilityService $eligibility,
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function approve(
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
                && $actor->can('verifications.approve')
                && $this->sessionSecurity->isValid(
                    $request,
                    $actor
                ),
                403
            );

            $snapshot = DB::table('expert_profiles')
                ->where('public_id', $publicId)
                ->first();

            abort_unless($snapshot, 404);

            abort_if(
                (int) $snapshot->user_id === (int) $actor->id,
                403,
                'Self-approval is prohibited.'
            );

            $expert = User::query()
                ->whereKey($snapshot->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $profile = DB::table('expert_profiles')
                ->where('id', $snapshot->id)
                ->where('user_id', $expert->id)
                ->lockForUpdate()
                ->first();

            abort_unless($profile, 404);

            abort_unless(
                $expert->isActive()
                && $expert->email_verified_at !== null,
                422,
                'Expert account is not eligible.'
            );

            if (!in_array(
                $profile->status,
                ['pending', 'active'],
                true
            )) {
                throw ValidationException::withMessages([
                    'profile' => 'Expert profile cannot be approved.',
                ]);
            }

            if (!$this->eligibility->hasVerifiedQualification(
                $expert->id
            )) {
                throw ValidationException::withMessages([
                    'qualifications' =>
                        'A valid verified qualification is required.',
                ]);
            }

            $hasPrimarySpecialization = DB::table(
                'expert_specializations as expert'
            )
                ->join(
                    'specializations',
                    'specializations.id',
                    '=',
                    'expert.specialization_id'
                )
                ->where(
                    'expert.expert_profile_id',
                    $profile->id
                )
                ->where('expert.is_primary', true)
                ->where('specializations.is_active', true)
                ->exists();

            if (!$hasPrimarySpecialization) {
                throw ValidationException::withMessages([
                    'specializations' =>
                        'An active primary specialization is required.',
                ]);
            }

            DB::table('expert_profiles')
                ->where('id', $profile->id)
                ->update([
                    'status' => 'active',
                    'verification_status' => 'verified',
                    'is_public' => false,
                    'updated_at' => now(),
                ]);

            $this->securityEvents->record(
                $request,
                'expert.profile.approved',
                'high',
                'success',
                $actor
            );

            return [
                'public_id' => $profile->public_id,
                'status' => 'active',
                'verification_status' => 'verified',
                'is_public' => false,
            ];

        }, 3);
    }

    public function setPublication(
        Request $request,
        User $actor,
        bool $publish
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $publish
        ): array {
            $actor = User::query()
                ->whereKey($actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $actor->isActive()
                && $actor->email_verified_at !== null
                && $this->sessionSecurity->isValid(
                    $request,
                    $actor
                ),
                403
            );

            $profile = DB::table('expert_profiles')
                ->where('user_id', $actor->id)
                ->lockForUpdate()
                ->first();

            abort_unless($profile, 404);

            if (
                $publish
                && !$this->eligibility->isEligible($actor)
            ) {
                throw ValidationException::withMessages([
                    'profile' =>
                        'Expert profile is not eligible for publication.',
                ]);
            }

            DB::table('expert_profiles')
                ->where('id', $profile->id)
                ->update([
                    'is_public' => $publish,
                    'updated_at' => now(),
                ]);

            $this->securityEvents->record(
                $request,
                $publish
                    ? 'expert.profile.published'
                    : 'expert.profile.unpublished',
                'info',
                'success',
                $actor
            );

            return [
                'public_id' => $profile->public_id,
                'is_public' => $publish,
            ];

        }, 3);
    }
}