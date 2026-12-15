<?php

namespace App\Shared\Services\Approvals;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApprovalWorkflowService
{
    public function resolvePublishedVersion(
        string $workflowCode
    ): object {
        $workflow = DB::table('approval_workflows')
            ->where('code', $workflowCode)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if (!$workflow) {
            throw ValidationException::withMessages([
                'workflow' => 'Approval workflow is unavailable.',
            ]);
        }

        $version = DB::table('approval_workflow_versions')
            ->where('approval_workflow_id', $workflow->id)
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('version')
            ->lockForUpdate()
            ->first();

        if (!$version) {
            throw ValidationException::withMessages([
                'workflow' => 'No published workflow version exists.',
            ]);
        }

        if ((bool) $version->allow_self_approval) {
            throw ValidationException::withMessages([
                'workflow' => 'Self-approval is prohibited.',
            ]);
        }

        $this->ensureSupportedConditions(
            $version->conditions
        );

        return $version;
    }

    public function steps(int $versionId): Collection
    {
        $steps = DB::table('approval_workflow_steps')
            ->where(
                'approval_workflow_version_id',
                $versionId
            )
            ->orderBy('step_order')
            ->lockForUpdate()
            ->get();

        if ($steps->isEmpty()) {
            throw ValidationException::withMessages([
                'workflow' => 'Workflow has no approval steps.',
            ]);
        }

        foreach ($steps as $step) {
            if ((int) $step->required_approvals < 1) {
                throw ValidationException::withMessages([
                    'workflow' => 'Invalid approval count.',
                ]);
            }

            if (
                !$step->required_role_id
                && !$step->required_permission_id
            ) {
                throw ValidationException::withMessages([
                    'workflow' => 'Each step requires authorization.',
                ]);
            }

            if (!in_array(
                $step->scope_type,
                ['global', 'organization'],
                true
            )) {
                throw ValidationException::withMessages([
                    'workflow' => 'Unsupported approval scope.',
                ]);
            }

            if (
                $step->timeout_hours !== null
                && (int) $step->timeout_hours < 1
            ) {
                throw ValidationException::withMessages([
                    'workflow' => 'Invalid approval timeout.',
                ]);
            }

            $this->ensureSupportedConditions(
                $step->conditions
            );
        }

        return $steps;
    }

    private function ensureSupportedConditions(
        mixed $conditions
    ): void {
        if (is_string($conditions)) {
            $conditions = json_decode(
                $conditions,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        }

        if (!in_array(
            $conditions,
            [null, []],
            true
        )) {
            throw ValidationException::withMessages([
                'workflow' =>
                    'Conditional workflow evaluation is not configured.',
            ]);
        }
    }
}