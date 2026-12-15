<?php

namespace App\Modules\Identity\Verification\Services;

use App\Models\User;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExpertProfileService
{
    public function __construct(
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function show(User $actor): array
    {
        $profile = DB::table('expert_profiles')
            ->where('user_id', $actor->id)
            ->first();

        abort_unless($profile, 404);

        return $this->response($profile);
    }

    public function save(
        Request $request,
        User $actor,
        array $data
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $data
        ) {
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

            $specializationIds = array_values(
                array_unique(
                    array_map(
                        'intval',
                        $data['specializations']
                    )
                )
            );

            $specializations = DB::table('specializations')
                ->whereIn('id', $specializationIds)
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if (
                $specializations->count()
                !== count($specializationIds)
            ) {
                throw ValidationException::withMessages([
                    'specializations' =>
                        'Invalid specialization selection.',
                ]);
            }

            $primaryId = (int)
                $data['primary_specialization_id'];

            if (!in_array(
                $primaryId,
                $specializationIds,
                true
            )) {
                throw ValidationException::withMessages([
                    'primary_specialization_id' =>
                        'Invalid primary specialization.',
                ]);
            }

            $profile = DB::table('expert_profiles')
                ->where('user_id', $actor->id)
                ->lockForUpdate()
                ->first();

            if (
                $profile
                && !in_array(
                    $profile->status,
                    ['pending', 'active'],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'status' =>
                        'This expert profile cannot be edited.',
                ]);
            }

            $values = [
                'professional_title_ar' =>
                    $data['professional_title_ar'],

                'professional_title_en' =>
                    $data['professional_title_en'] ?? null,

                'bio_ar' => $data['bio_ar'] ?? null,

                'bio_en' => $data['bio_en'] ?? null,

                'years_of_experience' =>
                    $data['years_of_experience'],

                'offers_online_consultations' =>
                    $data['offers_online_consultations'],

                'offers_field_consultations' =>
                    $data['offers_field_consultations'],

                'updated_at' => now(),
            ];

            if (!$profile) {
                $profileId = DB::table('expert_profiles')
                    ->insertGetId([
                        ...$values,

                        'public_id' =>
                            (string) Str::ulid(),

                        'user_id' => $actor->id,

                        'verification_status' =>
                            'unverified',

                        'status' => 'pending',

                        'is_public' => false,

                        'created_at' => now(),
                    ]);
            } else {
                $profileId = $profile->id;

                // Profile changes require renewed review.
                $values['verification_status'] =
                    'unverified';

                $values['status'] = 'pending';

                $values['is_public'] = false;

                DB::table('expert_profiles')
                    ->where('id', $profileId)
                    ->update($values);
            }

            DB::table('expert_specializations')
                ->where('expert_profile_id', $profileId)
                ->delete();

            $rows = [];

            foreach ($specializationIds as $id) {
                $rows[] = [
                    'expert_profile_id' => $profileId,

                    'specialization_id' => $id,

                    'is_primary' => $id === $primaryId,

                    'created_at' => now(),

                    'updated_at' => now(),
                ];
            }

            DB::table('expert_specializations')
                ->insert($rows);

            $this->securityEvents->record(
                $request,
                $profile
                    ? 'expert.profile.updated'
                    : 'expert.profile.created',
                'info',
                'success',
                $actor
            );

            return $this->show($actor);

        }, 3);
    }

    private function response(object $profile): array
    {
        $specializations = DB::table(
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
            ->select([
                'specializations.id',
                'specializations.code',
                'specializations.name_ar',
                'specializations.name_en',
                'expert.is_primary',
            ])
            ->orderByDesc('expert.is_primary')
            ->get();

        $qualifications = DB::table(
            'professional_qualifications'
        )
            ->where('user_id', $profile->user_id)
            ->where('verification_status', 'verified')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere(
                        'expires_at',
                        '>=',
                        now()->toDateString()
                    );
            })
            ->select([
                'public_id',
                'qualification_type',
                'title_ar',
                'title_en',
                'issuing_institution',
                'verification_status',
                'expires_at',
            ])
            ->get();

        return [
            'public_id' => $profile->public_id,

            'professional_title_ar' =>
                $profile->professional_title_ar,

            'professional_title_en' =>
                $profile->professional_title_en,

            'bio_ar' => $profile->bio_ar,

            'bio_en' => $profile->bio_en,

            'years_of_experience' =>
                (int) $profile->years_of_experience,

            'offers_online_consultations' =>
                (bool) $profile->offers_online_consultations,

            'offers_field_consultations' =>
                (bool) $profile->offers_field_consultations,

            'is_public' => (bool) $profile->is_public,

            'verification_status' =>
                $profile->verification_status,

            'status' => $profile->status,

            'specializations' => $specializations,

            'verified_qualifications' => $qualifications,

            'created_at' => $profile->created_at,

            'updated_at' => $profile->updated_at,
        ];
    }
}