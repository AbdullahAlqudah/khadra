<?php

namespace App\Modules\Identity\Verification\Services;

use App\Models\User;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Crypt;

class ProfessionalQualificationService
{
    public function __construct(
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents,
        private readonly VerificationRequestService $verificationRequests
    ) {}

    public function index(User $actor)
    {
        return DB::table('professional_qualifications as qualifications')
            ->leftJoin(
                'specializations',
                'specializations.id',
                '=',
                'qualifications.specialization_id'
            )
            ->leftJoin(
                'verification_requests as requests',
                'requests.id',
                '=',
                'qualifications.verification_request_id'
            )
            ->where('qualifications.user_id', $actor->id)
            ->select([
                'qualifications.public_id',
                'qualifications.qualification_type',
                'qualifications.title_ar',
                'qualifications.title_en',
                'qualifications.issuing_institution',
                'qualifications.issued_at',
                'qualifications.expires_at',
                'qualifications.verification_status',
                'specializations.name_ar as specialization_ar',
                'specializations.name_en as specialization_en',
                'requests.public_id as verification_public_id',
                'requests.status as request_status',
            ])
            ->orderByDesc('qualifications.id')
            ->paginate(20);
    }

    public function store(
        Request $request,
        User $actor,
        array $data
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $data
        ) {
            $actor = $this->lockActor(
                $request,
                $actor
            );

            if (!empty($data['specialization_id'])) {
                $specialization = DB::table('specializations')
                    ->where('id', $data['specialization_id'])
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                abort_unless($specialization, 422);
            }

            $publicId = (string) Str::ulid();

            DB::table('professional_qualifications')->insert([
                'public_id' => $publicId,
                'user_id' => $actor->id,

                'specialization_id' =>
                    $data['specialization_id'] ?? null,

                'qualification_type' =>
                    $data['qualification_type'],

                'title_ar' => $data['title_ar'],

                'title_en' => $data['title_en'] ?? null,

                'issuing_institution' =>
                    $data['issuing_institution'],

                'certificate_number' =>
                isset($data['certificate_number'])
                ? Crypt::encryptString($data['certificate_number'])
                : null,

                'issued_at' => $data['issued_at'] ?? null,

                'expires_at' => $data['expires_at'] ?? null,

                'verification_status' => 'unverified',

                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->securityEvents->record(
                $request,
                'qualification.created',
                'info',
                'success',
                $actor
            );

            return [
                'public_id' => $publicId,
                'title_ar' => $data['title_ar'],
                'title_en' => $data['title_en'] ?? null,
                'verification_status' => 'unverified',
            ];

        }, 3);
    }

    public function requestVerification(
        Request $request,
        User $actor,
        string $publicId
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $publicId
        ) {
            $actor = $this->lockActor(
                $request,
                $actor
            );

            $qualification = DB::table(
                'professional_qualifications'
            )
                ->where('public_id', $publicId)
                ->where('user_id', $actor->id)
                ->lockForUpdate()
                ->first();

            abort_unless($qualification, 404);

            if (
                $qualification->expires_at !== null
                && $qualification->expires_at
                    < now()->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'qualification' => 'Qualification has expired.',
                ]);
            }

            if ($qualification->verification_request_id) {
                $previous = DB::table('verification_requests')
                    ->where(
                        'id',
                        $qualification->verification_request_id
                    )
                    ->lockForUpdate()
                    ->first();

                if (
                    $previous
                    && !in_array(
                        $previous->status,
                        ['rejected', 'cancelled', 'expired'],
                        true
                    )
                ) {
                    throw ValidationException::withMessages([
                        'qualification' =>
                            'A verification request already exists.',
                    ]);
                }
            }

            $verification = $this->verificationRequests->create(
            $request,
            $actor,
            [
                'verification_type' =>
                    'professional_qualification',

                'target_type' => 'user',

                'target_public_id' => $actor->public_id,

                'applicant_notes' => null,
            ],
            (int) $qualification->id
                                    );

            DB::table('professional_qualifications')
                ->where('id', $qualification->id)
                ->update([
                    'verification_request_id' => $verification->id,
                    'verification_status' => 'unverified',
                    'updated_at' => now(),
                ]);

            $this->securityEvents->record(
                $request,
                'qualification.verification.created',
                'info',
                'success',
                $actor
            );

            return [
                'qualification_public_id' => $publicId,

                'verification_public_id' =>
                    $verification->public_id,

                'request_number' =>
                    $verification->request_number,

                'status' => $verification->status,
            ];

        }, 3);
    }

    public function specializations(): array
    {
        return DB::table('specializations')
            ->where('is_active', true)
            ->select([
                'id',
                'code',
                'name_ar',
                'name_en',
            ])
            ->orderBy('name_ar')
            ->get()
            ->all();
    }

    private function lockActor(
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
            && $this->sessionSecurity->isValid(
                $request,
                $actor
            ),
            403
        );

        return $actor;
    }
}