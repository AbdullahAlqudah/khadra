<?php

namespace App\Shared\Services\Approvals;

use App\Models\User;
use App\Shared\Enums\Approvals\ApprovalDecision;
use App\Shared\Enums\Approvals\ApprovalStatus;
use App\Shared\Enums\Approvals\ApprovalStepStatus;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApprovalDecisionService
{
    public function __construct(
        private readonly ApprovalAuthorizationService $authorization,
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function decide(
        Request $request,
        User $actor,
        string $publicId,
        ApprovalDecision $decision,
        ?string $notes = null
    ): object {
        return DB::transaction(function () use (
            $request,
            $actor,
            $publicId,
            $decision,
            $notes
        ): object {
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

            $approval = DB::table('approval_requests')
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            abort_unless($approval, 404);

            if (
                $approval->status
                !== ApprovalStatus::UnderReview->value
            ) {
                throw ValidationException::withMessages([
                    'approval' =>
                        'Approval request is not open.',
                ]);
            }

            $now = now();

            if (
                $approval->expires_at !== null
                && $now->greaterThanOrEqualTo(
                    $approval->expires_at
                )
            ) {
                throw ValidationException::withMessages([
                    'approval' =>
                        'Approval request has expired.',
                ]);
            }

            $step = DB::table(
                'approval_request_steps as request_steps'
            )
                ->join(
                    'approval_workflow_steps as workflow_steps',
                    'workflow_steps.id',
                    '=',
                    'request_steps.approval_workflow_step_id'
                )
                ->where(
                    'request_steps.approval_request_id',
                    $approval->id
                )
                ->where(
                    'request_steps.status',
                    ApprovalStepStatus::Pending->value
                )
                ->where(
                    'workflow_steps.approval_workflow_version_id',
                    $approval->approval_workflow_version_id
                )
                ->select([
                    'request_steps.*',
                    'workflow_steps.required_role_id',
                    'workflow_steps.required_permission_id',
                    'workflow_steps.scope_type',
                    'workflow_steps.timeout_hours',
                ])
                ->lockForUpdate()
                ->first();

            abort_unless($step, 409);

            abort_unless(
                $this->authorization->canDecide(
                    $actor,
                    $approval,
                    $step
                ),
                403
            );

            if (
                $step->due_at !== null
                && $now->greaterThanOrEqualTo(
                    $step->due_at
                )
            ) {
                throw ValidationException::withMessages([
                    'step' => 'Approval step has expired.',
                ]);
            }

            $alreadyDecided = DB::table('approval_decisions')
                ->where(
                    'approval_request_step_id',
                    $step->id
                )
                ->where(
                    'decided_by_user_id',
                    $actor->id
                )
                ->exists();

            if ($alreadyDecided) {
                throw ValidationException::withMessages([
                    'decision' =>
                        'You have already decided this step.',
                ]);
            }

            if (
                $decision !== ApprovalDecision::Approved
                && blank($notes)
            ) {
                throw ValidationException::withMessages([
                    'notes' =>
                        'Decision notes are required.',
                ]);
            }

            if (
                $notes !== null
                && mb_strlen($notes) > 5000
            ) {
                throw ValidationException::withMessages([
                    'notes' =>
                        'Decision notes are too long.',
                ]);
            }

            DB::table('approval_decisions')->insert([
                'approval_request_step_id' => $step->id,

                'decided_by_user_id' => $actor->id,

                'decision' => $decision->value,

                'notes' => $notes,

                'decided_at' => $now,
            ]);

            match ($decision) {
                ApprovalDecision::Approved =>
                    $this->handleApproval(
                        $approval,
                        $step
                    ),

                ApprovalDecision::Rejected =>
                    $this->finish(
                        $approval,
                        $step,
                        ApprovalStatus::Rejected,
                        ApprovalStepStatus::Rejected
                    ),

                ApprovalDecision::ChangesRequested =>
                    $this->finish(
                        $approval,
                        $step,
                        ApprovalStatus::ChangesRequested,
                        ApprovalStepStatus::ChangesRequested
                    ),
            };

            $this->securityEvents->record(
                $request,
                'approval.decision.' . $decision->value,
                'info',
                'success',
                $actor
            );

            return DB::table('approval_requests')
                ->where('id', $approval->id)
                ->first();

        }, 3);
    }

    private function handleApproval(
        object $approval,
        object $step
    ): void {
        $approvalsCount = DB::table('approval_decisions')
            ->where(
                'approval_request_step_id',
                $step->id
            )
            ->where(
                'decision',
                ApprovalDecision::Approved->value
            )
            ->count();

        if (
            $approvalsCount
            < (int) $step->required_approvals
        ) {
            return;
        }

        DB::table('approval_request_steps')
            ->where('id', $step->id)
            ->update([
                'status' =>
                    ApprovalStepStatus::Approved->value,

                'completed_at' => now(),

                'updated_at' => now(),
            ]);

        $nextStep = DB::table(
            'approval_request_steps as request_steps'
        )
            ->join(
                'approval_workflow_steps as workflow_steps',
                'workflow_steps.id',
                '=',
                'request_steps.approval_workflow_step_id'
            )
            ->where(
                'request_steps.approval_request_id',
                $approval->id
            )
            ->where(
                'request_steps.status',
                ApprovalStepStatus::Waiting->value
            )
            ->where(
                'request_steps.step_order',
                '>',
                $step->step_order
            )
            ->where(
                'workflow_steps.approval_workflow_version_id',
                $approval->approval_workflow_version_id
            )
            ->select([
                'request_steps.id',
                'workflow_steps.timeout_hours',
            ])
            ->orderBy('request_steps.step_order')
            ->lockForUpdate()
            ->first();

        if (!$nextStep) {
            $unfinished = DB::table('approval_request_steps')
                ->where(
                    'approval_request_id',
                    $approval->id
                )
                ->where(
                    'status',
                    '!=',
                    ApprovalStepStatus::Approved->value
                )
                ->exists();

            abort_if(
                $unfinished,
                409,
                'Approval steps are inconsistent.'
            );

            DB::table('approval_requests')
                ->where('id', $approval->id)
                ->update([
                    'status' =>
                        ApprovalStatus::Approved->value,

                    'resolved_at' => now(),

                    'updated_at' => now(),
                ]);

            return;
        }

        DB::table('approval_request_steps')
            ->where('id', $nextStep->id)
            ->update([
                'status' =>
                    ApprovalStepStatus::Pending->value,

                'started_at' => now(),

                'due_at' =>
                    $nextStep->timeout_hours !== null
                        ? now()->addHours(
                            (int) $nextStep->timeout_hours
                        )
                        : null,

                'updated_at' => now(),
            ]);
    }

    private function finish(
        object $approval,
        object $step,
        ApprovalStatus $approvalStatus,
        ApprovalStepStatus $stepStatus
    ): void {
        DB::table('approval_request_steps')
            ->where('id', $step->id)
            ->update([
                'status' => $stepStatus->value,
                'completed_at' => now(),
                'updated_at' => now(),
            ]);

        DB::table('approval_request_steps')
            ->where(
                'approval_request_id',
                $approval->id
            )
            ->where(
                'status',
                ApprovalStepStatus::Waiting->value
            )
            ->update([
                'status' =>
                    ApprovalStepStatus::Cancelled->value,

                'completed_at' => now(),

                'updated_at' => now(),
            ]);

        DB::table('approval_requests')
            ->where('id', $approval->id)
            ->update([
                'status' => $approvalStatus->value,
                'resolved_at' => now(),
                'updated_at' => now(),
            ]);
    }
}