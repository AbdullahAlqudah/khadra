<?php

namespace App\Shared\Services\Approvals;

use App\Shared\Enums\Approvals\ApprovalStatus;
use App\Shared\Enums\Approvals\ApprovalStepStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ApprovalExpirationService
{
    public function expire(): int
    {
        $expiredCount = 0;

        DB::table('approval_requests')
            ->whereIn('status', [
                ApprovalStatus::Pending->value,
                ApprovalStatus::UnderReview->value,
            ])
            ->where(function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->whereNotNull('expires_at')
                        ->where('expires_at', '<=', now());
                })
                ->orWhereExists(
                    function (Builder $query): void {
                        $query->selectRaw('1')
                            ->from('approval_request_steps')
                            ->whereColumn(
                                'approval_request_steps.approval_request_id',
                                'approval_requests.id'
                            )
                            ->where(
                                'approval_request_steps.status',
                                ApprovalStepStatus::Pending->value
                            )
                            ->whereNotNull('due_at')
                            ->where('due_at', '<=', now());
                    }
                );
            })
            ->select('id')
            ->chunkById(
                100,
                function (Collection $approvals) use (
                    &$expiredCount
                ): void {
                    foreach ($approvals as $approval) {
                        if ($this->expireOne($approval->id)) {
                            $expiredCount++;
                        }
                    }
                }
            );

        return $expiredCount;
    }

    private function expireOne(int $approvalId): bool
    {
        return DB::transaction(function () use (
            $approvalId
        ): bool {
            $approval = DB::table('approval_requests')
                ->where('id', $approvalId)
                ->lockForUpdate()
                ->first();

            if (
                !$approval
                || !in_array(
                    $approval->status,
                    [
                        ApprovalStatus::Pending->value,
                        ApprovalStatus::UnderReview->value,
                    ],
                    true
                )
            ) {
                return false;
            }

            $now = now();

            $expiredRequest =
                $approval->expires_at !== null
                && $now->greaterThanOrEqualTo(
                    $approval->expires_at
                );

            $expiredStep = DB::table('approval_request_steps')
                ->where(
                    'approval_request_id',
                    $approvalId
                )
                ->where(
                    'status',
                    ApprovalStepStatus::Pending->value
                )
                ->whereNotNull('due_at')
                ->where('due_at', '<=', $now)
                ->lockForUpdate()
                ->first();

            if (!$expiredRequest && !$expiredStep) {
                return false;
            }

            DB::table('approval_request_steps')
                ->where(
                    'approval_request_id',
                    $approvalId
                )
                ->where(
                    'status',
                    ApprovalStepStatus::Pending->value
                )
                ->update([
                    'status' =>
                        ApprovalStepStatus::Expired->value,

                    'completed_at' => $now,

                    'updated_at' => $now,
                ]);

            DB::table('approval_request_steps')
                ->where(
                    'approval_request_id',
                    $approvalId
                )
                ->where(
                    'status',
                    ApprovalStepStatus::Waiting->value
                )
                ->update([
                    'status' =>
                        ApprovalStepStatus::Cancelled->value,

                    'completed_at' => $now,

                    'updated_at' => $now,
                ]);

            DB::table('approval_requests')
                ->where('id', $approvalId)
                ->update([
                    'status' =>
                        ApprovalStatus::Expired->value,

                    'resolved_at' => $now,

                    'updated_at' => $now,
                ]);

            return true;

        }, 3);
    }
}