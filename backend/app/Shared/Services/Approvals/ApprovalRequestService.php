<?php

namespace App\Shared\Services\Approvals;

use App\Models\User;
use App\Shared\Enums\Approvals\ApprovalStatus;
use App\Shared\Enums\Approvals\ApprovalStepStatus;
use App\Shared\Services\Transactions\DocumentSequenceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApprovalRequestService
{
    public function __construct(
        private readonly ApprovalWorkflowService $workflows,
        private readonly DocumentSequenceService $sequences
    ) {}

    public function create(
        User $actor,
        string $workflowCode,
        string $subjectType,
        int $subjectId,
        ?int $organizationId = null,
        ?string $amount = null,
        ?int $currencyId = null,
        array $subjectSnapshot = [],
        ?string $reason = null
    ): object {
        return DB::transaction(function () use (
            $actor,
            $workflowCode,
            $subjectType,
            $subjectId,
            $organizationId,
            $amount,
            $currencyId,
            $subjectSnapshot,
            $reason
        ): object {
            $actor = User::query()
                ->whereKey($actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $actor->isActive()
                && $actor->email_verified_at !== null,
                403
            );

            $this->validateSubject(
                $subjectType,
                $subjectId
            );

            $this->validateAmount(
                $amount,
                $currencyId
            );

            if ($organizationId !== null) {
                $organization = DB::table('organizations')
                    ->where('id', $organizationId)
                    ->whereNull('deleted_at')
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->first();

                abort_unless($organization, 422);
            }

            $version = $this->workflows
                ->resolvePublishedVersion($workflowCode);

            $steps = $this->workflows->steps(
                $version->id
            );

            foreach ($steps as $step) {
                if (
                    $step->scope_type === 'organization'
                    && $organizationId === null
                ) {
                    throw ValidationException::withMessages([
                        'organization' =>
                            'Organization scope is required.',
                    ]);
                }
            }

            $existing = DB::table('approval_requests')
                ->where('subject_type', $subjectType)
                ->where('subject_id', $subjectId)
                ->whereIn('status', [
                    ApprovalStatus::Pending->value,
                    ApprovalStatus::UnderReview->value,
                ])
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'approval' =>
                        'An open approval request already exists.',
                ]);
            }

            $publicId = (string) Str::ulid();

            $requestNumber = $this->sequences->next(
                'approval_request'
            );

            $now = now();

            $approvalId = DB::table('approval_requests')
                ->insertGetId([
                    'public_id' => $publicId,

                    'request_number' => $requestNumber,

                    'approval_workflow_version_id' =>
                        $version->id,

                    'requested_by_user_id' => $actor->id,

                    'organization_id' => $organizationId,

                    'subject_type' => $subjectType,

                    'subject_id' => $subjectId,

                    'status' =>
                        ApprovalStatus::UnderReview->value,

                    'amount' => $amount,

                    'currency_id' => $currencyId,

                    'subject_snapshot' => json_encode(
                        $subjectSnapshot,
                        JSON_THROW_ON_ERROR
                    ),

                    'reason' => $reason,

                    'submitted_at' => $now,

                    'created_at' => $now,

                    'updated_at' => $now,
                ]);

            foreach ($steps->values() as $index => $step) {
                $isFirst = $index === 0;

                DB::table('approval_request_steps')
                    ->insert([
                        'approval_request_id' => $approvalId,

                        'approval_workflow_step_id' =>
                            $step->id,

                        'step_order' => $step->step_order,

                        'status' => $isFirst
                            ? ApprovalStepStatus::Pending->value
                            : ApprovalStepStatus::Waiting->value,

                        'required_approvals' =>
                            $step->required_approvals,

                        'started_at' =>
                            $isFirst ? $now : null,

                        'due_at' =>
                            $isFirst && $step->timeout_hours
                                ? $now->copy()->addHours(
                                    (int) $step->timeout_hours
                                )
                                : null,

                        'created_at' => $now,

                        'updated_at' => $now,
                    ]);
            }

            return $this->find($publicId);

        }, 3);
    }

    private function find(string $publicId): object
    {
        $approval = DB::table('approval_requests')
            ->where('public_id', $publicId)
            ->first();

        abort_unless($approval, 404);

        return $approval;
    }

    private function validateSubject(
        string $subjectType,
        int $subjectId
    ): void {
        if (
            $subjectId < 1
            || !preg_match(
                '/^[a-z][a-z0-9_]{0,99}$/',
                $subjectType
            )
        ) {
            throw ValidationException::withMessages([
                'subject' => 'Invalid approval subject.',
            ]);
        }
    }

    private function validateAmount(
        ?string $amount,
        ?int $currencyId
    ): void {
        if (
            ($amount === null)
            !== ($currencyId === null)
        ) {
            throw ValidationException::withMessages([
                'amount' =>
                    'Amount and currency must be supplied together.',
            ]);
        }

        if ($amount === null) {
            return;
        }

        if (!preg_match(
            '/^\d{1,16}(\.\d{1,3})?$/',
            $amount
        )) {
            throw ValidationException::withMessages([
                'amount' => 'Invalid monetary amount.',
            ]);
        }

        $currency = DB::table('currencies')
            ->where('id', $currencyId)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if (!$currency) {
            throw ValidationException::withMessages([
                'currency' => 'Currency is unavailable.',
            ]);
        }
    }
}