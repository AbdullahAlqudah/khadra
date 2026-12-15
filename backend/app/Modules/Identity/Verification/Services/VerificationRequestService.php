<?php

namespace App\Modules\Identity\Verification\Services;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerActivity;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Modules\Identity\Verification\Enums\VerificationTargetType;
use App\Shared\Services\Transactions\DocumentSequenceService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VerificationRequestService
{

    public function index(
        User $user,
        ?string $targetType = null,
        ?string $targetPublicId = null
    ): array
    {
        abort_unless(
            $user->isActive()
                && $user->email_verified_at,
            403
        );

        $target = null;
        $targetEnum = null;

        if ($targetType !== null || $targetPublicId !== null) {
            abort_unless(
                $targetType !== null && $targetPublicId !== null,
                422
            );

            $targetEnum = VerificationTargetType::tryFrom(
                $targetType
            );

            abort_unless($targetEnum !== null, 422);

            $target = $this->access->resolveTarget(
                $targetEnum,
                $targetPublicId
            );

            abort_unless(
                $this->access->canManageTarget(
                    $user,
                    $targetEnum,
                    $target
                ),
                404
            );
        }

        /** @var \Illuminate\Pagination\CursorPaginator $requests */
        $requests = DB::table('verification_requests')
            ->join(
                'verification_types',
                'verification_types.id',
                '=',
                'verification_requests.verification_type_id'
            )
            ->where(
                'verification_requests.submitted_by_user_id',
                $user->id
            )
            ->select([
                'verification_requests.*',
                'verification_types.code as verification_type',
                'verification_types.target_type',
                'verification_types.requires_expiry_date',
            ])
            ->when(
                $target !== null && $targetEnum !== null,
                function ($query) use ($target, $targetEnum) {
                    $query
                        ->where(
                            'verification_requests.' . $targetEnum->foreignKey(),
                            $target->getKey()
                        )
                        ->where(
                            'verification_types.target_type',
                            $targetEnum->value
                        );
                }
            )
            ->orderByDesc('verification_requests.id')
            ->cursorPaginate(
                20,
                ['*'],
                'cursor'
            );

        $items = collect($requests->items())
            ->filter(
                fn($verification) =>
                $this->access->canManageRequest(
                    $user,
                    $verification
                )
            )
            ->values();

        return [
            'items' => $items,

            'next_cursor' =>
            $requests->nextCursor()?->encode(),

            'previous_cursor' =>
            $requests->previousCursor()?->encode(),
        ];
    }

    private const ACTIVITY_TYPES = [
        'supplier_license' => 'supplier',

        'nursery_license' => 'nursery',

        'service_provider_license' => 'service_provider',

        'marketplace_seller_verification' =>
        'marketplace_seller',

        'agricultural_expert_verification' =>
        'agricultural_expert',
    ];

    private const OPEN_STATUSES = [
        'draft',
        'submitted',
        'under_review',
        'changes_requested',
    ];

    public function __construct(
        private readonly VerificationAccessService $access,
        private readonly SessionSecurityService $sessionSecurity,
        private readonly DocumentSequenceService $sequences,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function create(
        Request $request,
        User $actor,
        array $data,
        ?int $qualificationId = null
    ): object {
        return DB::transaction(function () use (
            $request,
            $actor,
            $data,
            $qualificationId

        ) {
            $actor = User::query()
                ->whereKey($actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $actor->isActive()
                    && $actor->email_verified_at
                    && $this->sessionSecurity->isValid(
                        $request,
                        $actor
                    ),
                403
            );

            $targetType = VerificationTargetType::from(
                $data['target_type']
            );

            $target = $this->access->resolveTarget(
                $targetType,
                $data['target_public_id']
            );

            $target = $this->lockTarget($target);

            abort_unless(
                $this->access->canManageTarget(
                    $actor,
                    $targetType,
                    $target
                ),
                404
            );

            $type = DB::table('verification_types')
                ->where('code', $data['verification_type'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (
                !$type
                || $type->target_type !== $targetType->value
            ) {
                throw ValidationException::withMessages([
                    'verification_type' =>
                    'Invalid verification type for this target.',
                ]);
            }

            if ($target instanceof PartnerActivity) {
                $this->validateActivityType(
                    $target,
                    $type->code
                );
            }

                $foreignKey = $targetType->foreignKey();

                if ($type->code === 'professional_qualification') {

                    if (
                        $qualificationId === null
                        || !$target instanceof User
                        || (int) $target->id !== (int) $actor->id
                    ) {
                        throw ValidationException::withMessages([
                            'qualification' =>
                                'Use the qualification verification endpoint.',
                        ]);
                    }

                    $qualification = DB::table('professional_qualifications')
                        ->where('id', $qualificationId)
                        ->where('user_id', $actor->id)
                        ->lockForUpdate()
                        ->first();

                    abort_unless($qualification, 404);

                    if (
                        $qualification->expires_at !== null
                        && $qualification->expires_at < today()->toDateString()
                    ) {
                        throw ValidationException::withMessages([
                            'qualification' => 'Qualification has expired.',
                        ]);
                    }

                    $existing = $qualification->verification_request_id
                        && DB::table('verification_requests')
                            ->where('id', $qualification->verification_request_id)
                            ->whereNotIn('status', [
                                'rejected',
                                'cancelled',
                                'expired',
                            ])
                            ->exists();

                } else {

                    $existing = DB::table('verification_requests')
                        ->where('verification_type_id', $type->id)
                        ->where($foreignKey, $target->id)
                        ->whereIn('status', self::OPEN_STATUSES)
                        ->exists();
                }

                if ($existing) {
                    throw ValidationException::withMessages([
                        'verification_type' =>
                            'A verification request already exists.',
                    ]);
                }

            $publicId = (string) Str::ulid();

            $values = [
                'public_id' => $publicId,

                'request_number' =>
                $this->sequences->next(
                    'verification_request'
                ),

                'verification_type_id' => $type->id,

                'user_id' => null,
                'organization_id' => null,
                'partner_id' => null,
                'partner_activity_id' => null,

                'submitted_by_user_id' => $actor->id,

                'status' => 'draft',

                'applicant_notes' =>
                $data['applicant_notes'] ?? null,

                'created_at' => now(),
                'updated_at' => now(),
            ];

            $values[$foreignKey] = $target->id;

            DB::table('verification_requests')
                ->insert($values);

            $this->securityEvents->record(
                $request,
                'verification.request.created',
                'info',
                'success',
                $actor
            );

            return $this->find($publicId);
        }, 3);
    }

    public function find(string $publicId): object
    {
        $verification = DB::table('verification_requests')
            ->join(
                'verification_types',
                'verification_types.id',
                '=',
                'verification_requests.verification_type_id'
            )
            ->where(
                'verification_requests.public_id',
                $publicId
            )
            ->select([
                'verification_requests.*',
                'verification_types.code as verification_type',
                'verification_types.target_type',
                'verification_types.requires_expiry_date',
            ])
            ->first();

        abort_unless($verification, 404);

        return $verification;
    }

    public function show(
        User $user,
        string $publicId
    ): object {
        $verification = $this->find($publicId);

        abort_unless(
            $this->access->canManageRequest(
                $user,
                $verification
            ),
            404
        );

        return $verification;
    }

    public function types(): array
    {
        return DB::table('verification_types')
            ->where('is_active', true)
            ->select([
                'code',
                'name_ar',
                'name_en',
                'description_ar',
                'description_en',
                'target_type',
                'requires_expiry_date',
                'requires_manual_review',
            ])
            ->orderBy('id')
            ->get()
            ->all();
    }

    private function lockTarget(Model $target): Model
    {
        $partner = null;

        if ($target instanceof PartnerActivity) {
            $partner = Partner::query()
                ->findOrFail($target->partner_id);
        } elseif ($target instanceof Partner) {
            $partner = $target;
        }

        if ($partner !== null) {
            if ($partner->organization_id !== null) {
                Organization::query()
                    ->whereKey($partner->organization_id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            Partner::query()
                ->whereKey($partner->id)
                ->lockForUpdate()
                ->firstOrFail();
        }

        return $target->newQuery()
            ->whereKey($target->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function validateActivityType(
        PartnerActivity $activity,
        string $verificationType
    ): void {
        $expectedCode =
            self::ACTIVITY_TYPES[$verificationType] ?? null;

        $actualCode = DB::table('activities')
            ->where('id', $activity->activity_id)
            ->where('is_active', true)
            ->value('code');

        if (
            !$expectedCode
            || $actualCode !== $expectedCode
        ) {
            throw ValidationException::withMessages([
                'verification_type' =>
                'This verification type does not match the activity.',
            ]);
        }
    }
}
