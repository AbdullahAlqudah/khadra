<?php

namespace App\Modules\Identity\Verification\Services;

use App\Models\User;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerificationReviewService
{
    public function __construct(
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function index(
        User $actor,
        ?string $status = null,
        ?string $targetType = null,
        ?string $targetPublicId = null
    )
    {
        abort_unless(
            $actor->can('verifications.view'),
            403
        );

        $targets = [
            'user' => ['users', 'user_id'],
            'organization' => ['organizations', 'organization_id'],
            'partner' => ['partners', 'partner_id'],
            'partner_activity' => ['partner_activities', 'partner_activity_id'],
        ];

        $targetColumn = null;
        $targetId = null;

        if ($targetType !== null || $targetPublicId !== null) {
            abort_unless(
                isset($targets[$targetType]) && $targetPublicId,
                422
            );

            [$table, $targetColumn] = $targets[$targetType];

            $targetId = DB::table($table)
                ->where('public_id', $targetPublicId)
                ->value('id');

            abort_unless($targetId !== null, 404);
        }

        return DB::table('verification_requests as requests')
            ->join(
                'verification_types as types',
                'types.id',
                '=',
                'requests.verification_type_id'
            )
            ->leftJoin('users as target_user', 'target_user.id', '=', 'requests.user_id')
            ->leftJoin('organizations as target_org', 'target_org.id', '=', 'requests.organization_id')
            ->leftJoin('partners as target_partner', 'target_partner.id', '=', 'requests.partner_id')
            ->leftJoin('partner_activities as target_activity', 'target_activity.id', '=', 'requests.partner_activity_id')
            ->leftJoin('partners as activity_partner', 'activity_partner.id', '=', 'target_activity.partner_id')
            ->leftJoin('organizations as partner_org', 'partner_org.id', '=', 'target_partner.organization_id')
            ->leftJoin('organizations as activity_org', 'activity_org.id', '=', 'activity_partner.organization_id')
            ->leftJoin('users as partner_user', 'partner_user.id', '=', 'target_partner.user_id')
            ->leftJoin('users as activity_user', 'activity_user.id', '=', 'activity_partner.user_id')
            ->whereNotNull('requests.submitted_at')
            ->when(
                $targetColumn !== null,
                fn ($query) => $query
                    ->where("requests.{$targetColumn}", $targetId)
                    ->where('types.target_type', $targetType)
            )
            ->when(
                $status,
                fn ($query) => $query->where(
                    'requests.status',
                    $status
                )
            )
            ->select([
                'requests.public_id',
                'requests.request_number',
                'types.code as verification_type',
                'types.target_type',
                DB::raw("COALESCE(target_org.legal_name, partner_org.legal_name, activity_org.legal_name, target_user.name, partner_user.name, activity_user.name, target_partner.partner_number, activity_partner.partner_number) as target_name"),
                'requests.status',
                'requests.submitted_at',
                'requests.resolved_at',
                'requests.expires_at',
            ])
            ->orderByDesc('requests.submitted_at')
            ->paginate(20);
    }

    public function show(
        User $actor,
        string $publicId
    ): array {
        abort_unless(
            $actor->can('verifications.view'),
            403
        );

        $verification = $this->find($publicId);

        abort_if(
            $verification->submitted_at === null,
            404
        );

        $documents = DB::table(
            'verification_documents as documents'
        )
            ->join(
                'media_files as media',
                'media.id',
                '=',
                'documents.media_file_id'
            )
            ->where(
                'documents.verification_request_id',
                $verification->id
            )
            ->whereNull('media.deleted_at')
            ->select([
                'documents.public_id',
                'documents.document_type',
                'documents.issuing_authority',
                'documents.issued_at',
                'documents.expires_at',
                'documents.status',
                'documents.review_notes',
                'media.original_name',
                'media.mime_type',
                'media.scan_status',
            ])
            ->get();

        $reviews = DB::table('verification_reviews')
            ->where(
                'verification_request_id',
                $verification->id
            )
            ->select([
                'decision',
                'previous_status',
                'new_status',
                'notes',
                'reviewed_at',
            ])
            ->orderBy('id')
            ->get();

        return [
            'request' => array_merge(
                $this->response($verification),
                [
                    'assigned_to_me' =>
                        (int) $verification->assigned_to_user_id
                        === (int) $actor->id,
                ]
            ),
            'documents' => $documents,
            'reviews' => $reviews,
        ];
    }

    public function claim(
        Request $request,
        User $actor,
        string $publicId
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $publicId
        ) {
            $actor = $this->authorizeReviewer(
                $request,
                $actor
            );

            $verification = $this->find(
                $publicId,
                true
            );

            $this->preventSelfReview(
                $actor,
                $verification
            );

            if ($verification->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'status' => 'Request is not awaiting review.',
                ]);
            }

            DB::table('verification_requests')
                ->where('id', $verification->id)
                ->update([
                    'assigned_to_user_id' => $actor->id,
                    'status' => 'under_review',
                    'updated_at' => now(),
                ]);

            $this->securityEvents->record(
                $request,
                'verification.review.started',
                'info',
                'success',
                $actor
            );

            return $this->response(
                $this->find($publicId)
            );

        }, 3);
    }

    public function decide(
        Request $request,
        User $actor,
        string $publicId,
        array $data
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $publicId,
            $data
        ) {
            $actor = $this->authorizeReviewer(
                $request,
                $actor
            );

            $verification = $this->find(
                $publicId,
                true
            );

            $this->preventSelfReview(
                $actor,
                $verification
            );

            abort_unless(
                (int) $verification->assigned_to_user_id
                    === (int) $actor->id,
                403
            );

            if ($verification->status !== 'under_review') {
                throw ValidationException::withMessages([
                    'status' => 'Request is not under review.',
                ]);
            }

            $decision = $data['decision'];

            $notes = $data['notes'] ?? null;

            $expiresAt = null;

            if ($decision === 'approved') {
                $expiresAt = $this->validateDocuments(
                    $verification
                );

                $this->applyApproval(
                    $verification,
                    $expiresAt
                );
            }

            DB::table('verification_requests')
                ->where('id', $verification->id)
                ->update([
                    'status' => $decision,

                    'expires_at' => $expiresAt,

                    'resolved_at' =>
                        $decision === 'changes_requested'
                            ? null
                            : now(),

                    'updated_at' => now(),
                ]);

            DB::table('verification_reviews')->insert([
                'verification_request_id' =>
                    $verification->id,

                'reviewer_user_id' => $actor->id,

                'decision' => $decision,

                'previous_status' =>
                    $verification->status,

                'new_status' => $decision,

                'notes' => $notes,

                'reviewed_at' => now(),

                'created_at' => now(),

                'updated_at' => now(),
            ]);

            $this->securityEvents->record(
                $request,
                'verification.request.' . $decision,
                'info',
                'success',
                $actor
            );

            return $this->response(
                $this->find($publicId)
            );

        }, 3);
    }

    private function authorizeReviewer(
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
            && $actor->can('verifications.approve')
            && $this->sessionSecurity->isValid(
                $request,
                $actor
            ),
            403
        );

        return $actor;
    }

    private function preventSelfReview(
        User $actor,
        object $verification
    ): void {
        abort_if(
            (int) $verification->submitted_by_user_id
                === (int) $actor->id,
            403,
            'Self-review is prohibited.'
        );

        abort_if(
            (int) $verification->user_id
                === (int) $actor->id,
            403,
            'Self-review is prohibited.'
        );

        $organizationId =
            $verification->organization_id;

        $partnerId = $verification->partner_id;

        if ($verification->partner_activity_id) {
            $partnerId = DB::table('partner_activities')
                ->where(
                    'id',
                    $verification->partner_activity_id
                )
                ->value('partner_id');
        }

        if ($partnerId) {
            $partner = DB::table('partners')
                ->where('id', $partnerId)
                ->first();

            abort_unless($partner, 404);

            abort_if(
                (int) $partner->user_id
                    === (int) $actor->id,
                403,
                'Self-review is prohibited.'
            );

            $organizationId =
                $partner->organization_id;
        }

        if ($organizationId) {
            $isMember = DB::table(
                'organization_members'
            )
                ->where(
                    'organization_id',
                    $organizationId
                )
                ->where('user_id', $actor->id)
                ->where('status', 'active')
                ->whereNull('left_at')
                ->exists();

            abort_if(
                $isMember,
                403,
                'Organization members cannot review their own organization.'
            );
        }
    }

    private function validateDocuments(
        object $verification
    ): ?string {
        $documents = DB::table(
            'verification_documents as documents'
        )
            ->join(
                'media_files as media',
                'media.id',
                '=',
                'documents.media_file_id'
            )
            ->where(
                'documents.verification_request_id',
                $verification->id
            )
            ->select([
                'documents.expires_at',
                'documents.status as document_status',
                'media.scan_status',
                'media.status as media_status',
                'media.visibility',
                'media.deleted_at',
            ])
            ->lockForUpdate()
            ->get();

        if ($documents->isEmpty()) {
            throw ValidationException::withMessages([
                'documents' => 'Documents are required.',
            ]);
        }

        foreach ($documents as $document) {
            if (
                $document->scan_status !== 'clean'
                || $document->media_status !== 'active'
                || $document->visibility !== 'private'
                || $document->deleted_at !== null
                || $document->document_status === 'rejected'
            ) {
                throw ValidationException::withMessages([
                    'documents' =>
                        'All documents must be valid and pass security scanning.',
                ]);
            }

            if (
                $document->expires_at !== null
                && $document->expires_at
                    < now()->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'documents' => 'A document has expired.',
                ]);
            }
        }

        $expiry = $documents
            ->pluck('expires_at')
            ->filter()
            ->sort()
            ->first();

        if (
            $verification->requires_expiry_date
            && !$expiry
        ) {
            throw ValidationException::withMessages([
                'documents' => 'Expiry date is required.',
            ]);
        }

        return $expiry
            ? \Illuminate\Support\Carbon::parse($expiry)
                ->endOfDay()
                ->toDateTimeString()
            : null;
    }

    private function applyApproval(
        object $verification,
        ?string $expiresAt
    ): void {
        switch ($verification->verification_type) {
            case 'organization_registration':

                DB::table('organizations')
                    ->where(
                        'id',
                        $verification->organization_id
                    )
                    ->whereNull('deleted_at')
                    ->update([
                        'verification_status' => 'verified',
                        'updated_at' => now(),
                    ]);

                break;

            case 'partner_verification':

                DB::table('partners')
                    ->where(
                        'id',
                        $verification->partner_id
                    )
                    ->update([
                        'verification_status' => 'verified',
                        'verified_at' => now(),
                        'updated_at' => now(),
                    ]);

                break;

            case 'supplier_license':
            case 'nursery_license':
            case 'service_provider_license':
            case 'marketplace_seller_verification':
            case 'agricultural_expert_verification':

                DB::table('partner_activities')
                    ->where(
                        'id',
                        $verification->partner_activity_id
                    )
                    ->update([
                        'verification_status' => 'verified',
                        'license_expires_at' => $expiresAt,
                        'updated_at' => now(),
                    ]);

                break;

            case 'professional_qualification':

                $qualifications = DB::table(
                    'professional_qualifications'
                )
                    ->where(
                        'verification_request_id',
                        $verification->id
                    )
                    ->where(
                        'user_id',
                        $verification->user_id
                    );

                if ($qualifications->count() !== 1) {
                    throw ValidationException::withMessages([
                        'qualification' =>
                            'Exactly one linked qualification is required.',
                    ]);
                }

                $qualifications->update([
                    'verification_status' => 'verified',
                    'updated_at' => now(),
                ]);

                break;

            case 'identity':

                // Identity approval is recorded on
                // the verification request itself.

                break;

            default:

                throw ValidationException::withMessages([
                    'verification_type' =>
                        'Unsupported verification type.',
                ]);
        }

        DB::table('verification_documents')
            ->where(
                'verification_request_id',
                $verification->id
            )
            ->update([
                'status' => 'approved',
                'updated_at' => now(),
            ]);
    }

    private function find(
        string $publicId,
        bool $lock = false
    ): object {
        $query = DB::table(
            'verification_requests as requests'
        )
            ->join(
                'verification_types as types',
                'types.id',
                '=',
                'requests.verification_type_id'
            )
            ->where('requests.public_id', $publicId)
            ->select([
                'requests.*',
                'types.code as verification_type',
                'types.target_type',
                'types.requires_expiry_date',
            ]);

        if ($lock) {
            $query->lockForUpdate();
        }

        $verification = $query->first();

        abort_unless($verification, 404);

        return $verification;
    }

    private function response(
        object $verification
    ): array {
        return [
            'public_id' => $verification->public_id,

            'request_number' =>
                $verification->request_number,

            'verification_type' =>
                $verification->verification_type,

            'target_type' => $verification->target_type,

            'status' => $verification->status,

            'applicant_notes' =>
                $verification->applicant_notes,

            'submitted_at' => $verification->submitted_at,

            'resolved_at' => $verification->resolved_at,

            'expires_at' => $verification->expires_at,
        ];
    }
}