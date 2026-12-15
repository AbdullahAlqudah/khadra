<?php

namespace App\Modules\Identity\Verification\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ExpertEligibilityService
{
    public function hasVerifiedQualification(
        int $userId
    ): bool {
        return $this->verifiedQualifications()
            ->where('qualifications.user_id', $userId)
            ->exists();
    }

    public function verifiedQualifications(): Builder
    {
        return DB::table('professional_qualifications as qualifications')
            ->join(
                'verification_requests as requests',
                'requests.id',
                '=',
                'qualifications.verification_request_id'
            )
            ->join(
                'verification_types as types',
                'types.id',
                '=',
                'requests.verification_type_id'
            )

            ->where('qualifications.verification_status', 'verified')
            ->whereColumn('requests.user_id', 'qualifications.user_id')
            ->where('requests.status', 'approved')
            ->where('types.code', 'professional_qualification')
            ->where('types.target_type', 'user')
            ->where('types.is_active', true)
            ->where(function (Builder $query): void {
                $query->whereNull('qualifications.issued_at')
                    ->orWhere('qualifications.issued_at', '<=', today()->toDateString());
            })
            ->whereIn('qualifications.qualification_type', [
                'academic_degree',
                'professional_certificate',
                'professional_license',
            ])
            ->where(function (Builder $query): void {
                $query->whereNull('qualifications.expires_at')
                    ->orWhere(
                        'qualifications.expires_at',
                        '>=',
                        now()->toDateString()
                    );
            })
            ->where(function (Builder $query): void {
                $query->whereNull('requests.expires_at')
                    ->orWhere(
                        'requests.expires_at',
                        '>',
                        now()
                    );
            })
            ;
    }

    public function isEligible(User $user): bool
    {
        if (
            !$user->isActive()
            || $user->email_verified_at === null
        ) {
            return false;
        }

        $profile = DB::table('expert_profiles')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->where('verification_status', 'verified')
            ->first();

        if (!$profile) {
            return false;
        }

        $hasSpecialization = DB::table(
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

        return $hasSpecialization
            && $this->hasVerifiedQualification($user->id);
    }

    public function canPublish(User $user): bool
    {
        if (!$this->isEligible($user)) {
            return false;
        }

        return DB::table('expert_profiles')
            ->where('user_id', $user->id)
            ->where('is_public', true)
            ->exists();
    }

    public function canOfferOnlineConsultations(
        User $user
    ): bool {
        return $this->canPublish($user)
            && DB::table('expert_profiles')
                ->where('user_id', $user->id)
                ->where('offers_online_consultations', true)
                ->exists();
    }

    public function canOfferFieldConsultations(
        User $user
    ): bool {
        return $this->canPublish($user)
            && DB::table('expert_profiles')
                ->where('user_id', $user->id)
                ->where('offers_field_consultations', true)
                ->exists();
    }
}