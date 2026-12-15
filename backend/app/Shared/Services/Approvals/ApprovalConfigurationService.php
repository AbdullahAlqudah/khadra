<?php

namespace App\Shared\Services\Approvals;

use App\Models\User;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApprovalConfigurationService
{
    public function __construct(
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents,
        private readonly ApprovalWorkflowService $workflows
    ) {}

    public function index(): LengthAwarePaginator
    {
        return DB::table('approval_workflows')
            ->select([
                'code',
                'module',
                'name_ar',
                'name_en',
                'is_active',
                'created_at',
                'updated_at',
            ])
            ->orderBy('module')
            ->orderBy('code')
            ->paginate(20);
    }

    public function show(string $code): array
    {
        $workflow = DB::table('approval_workflows')
            ->where('code', $code)
            ->first();

        abort_unless($workflow, 404);

        $versions = DB::table('approval_workflow_versions')
            ->where('approval_workflow_id', $workflow->id)
            ->orderByDesc('version')
            ->get();

        $result = [];

        foreach ($versions as $version) {
            $steps = DB::table('approval_workflow_steps')
                ->where(
                    'approval_workflow_version_id',
                    $version->id
                )
                ->select([
                    'step_order',
                    'name_ar',
                    'name_en',
                    'required_role_id',
                    'required_permission_id',
                    'scope_type',
                    'required_approvals',
                    'timeout_hours',
                    'conditions',
                ])
                ->orderBy('step_order')
                ->get();

            $result[] = [
                'version' => (int) $version->version,
                'status' => $version->status,
                'allow_self_approval' =>
                    (bool) $version->allow_self_approval,
                'published_at' => $version->published_at,
                'steps' => $steps,
            ];
        }

        return [
            'code' => $workflow->code,
            'module' => $workflow->module,
            'name_ar' => $workflow->name_ar,
            'name_en' => $workflow->name_en,
            'is_active' => (bool) $workflow->is_active,
            'versions' => $result,
        ];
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
        ): array {
            $actor = $this->authorizeActor(
                $request,
                $actor,
                'approvals.create'
            );

            $workflow = DB::table('approval_workflows')
                ->where('code', $data['code'])
                ->lockForUpdate()
                ->first();

            if (!$workflow) {
                $workflowId = DB::table('approval_workflows')
                    ->insertGetId([
                        'code' => $data['code'],
                        'module' => $data['module'],
                        'name_ar' => $data['name_ar'],
                        'name_en' => $data['name_en'],
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
            } else {
                $workflowId = $workflow->id;

                if ($workflow->module !== $data['module']) {
                    throw ValidationException::withMessages([
                        'module' =>
                            'Workflow module cannot be changed.',
                    ]);
                }

                DB::table('approval_workflows')
                    ->where('id', $workflowId)
                    ->update([
                        'name_ar' => $data['name_ar'],
                        'name_en' => $data['name_en'],
                        'updated_at' => now(),
                    ]);
            }

            $draftExists = DB::table(
                'approval_workflow_versions'
            )
                ->where('approval_workflow_id', $workflowId)
                ->where('status', 'draft')
                ->exists();

            if ($draftExists) {
                throw ValidationException::withMessages([
                    'workflow' =>
                        'A draft version already exists.',
                ]);
            }

            $nextVersion = (int) DB::table(
                'approval_workflow_versions'
            )
                ->where('approval_workflow_id', $workflowId)
                ->max('version') + 1;

            $versionId = DB::table(
                'approval_workflow_versions'
            )->insertGetId([
                'approval_workflow_id' => $workflowId,
                'version' => $nextVersion,
                'status' => 'draft',
                'conditions' => null,
                'allow_self_approval' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach (
                array_values($data['steps']) as $index => $step
            ) {
                DB::table('approval_workflow_steps')
                    ->insert([
                        'approval_workflow_version_id' =>
                            $versionId,

                        'step_order' => $index + 1,

                        'name_ar' => $step['name_ar'],

                        'name_en' => $step['name_en'],

                        'required_role_id' =>
                            $step['required_role_id'] ?? null,

                        'required_permission_id' =>
                            $step['required_permission_id'] ?? null,

                        'scope_type' => $step['scope_type'],

                        'required_approvals' =>
                            $step['required_approvals'],

                        'timeout_hours' =>
                            $step['timeout_hours'] ?? null,

                        'conditions' => null,

                        'created_at' => now(),

                        'updated_at' => now(),
                    ]);
            }

            $this->workflows->steps($versionId);

            $this->securityEvents->record(
                $request,
                'approval.workflow.draft.created',
                'info',
                'success',
                $actor
            );

            return $this->show($data['code']);

        }, 3);
    }

    public function publish(
        Request $request,
        User $actor,
        string $code,
        int $versionNumber
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $code,
            $versionNumber
        ): array {
            $actor = $this->authorizeActor(
                $request,
                $actor,
                'approvals.approve'
            );

            $workflow = DB::table('approval_workflows')
                ->where('code', $code)
                ->lockForUpdate()
                ->first();

            abort_unless($workflow, 404);

            $version = DB::table(
                'approval_workflow_versions'
            )
                ->where(
                    'approval_workflow_id',
                    $workflow->id
                )
                ->where('version', $versionNumber)
                ->lockForUpdate()
                ->first();

            abort_unless($version, 404);

            if ($version->status !== 'draft') {
                throw ValidationException::withMessages([
                    'version' =>
                        'Only draft versions can be published.',
                ]);
            }

            if ((bool) $version->allow_self_approval) {
                throw ValidationException::withMessages([
                    'version' =>
                        'Self-approval is prohibited.',
                ]);
            }

            $steps = $this->workflows->steps($version->id);

            foreach ($steps as $step) {
                if ($step->scope_type !== 'global') {
                    throw ValidationException::withMessages([
                        'scope' =>
                            'Organization-scoped approvals are not enabled yet.',
                    ]);
                }
            }

            DB::table('approval_workflow_versions')
                ->where('id', $version->id)
                ->update([
                    'status' => 'published',
                    'published_by_user_id' => $actor->id,
                    'published_at' => now(),
                    'updated_at' => now(),
                ]);

            $this->securityEvents->record(
                $request,
                'approval.workflow.published',
                'high',
                'success',
                $actor
            );

            return $this->show($code);

        }, 3);
    }

    public function discardDraft(
        Request $request,
        User $actor,
        string $code,
        int $versionNumber
    ): void {
        DB::transaction(function () use (
            $request,
            $actor,
            $code,
            $versionNumber
        ): void {
            $actor = $this->authorizeActor(
                $request,
                $actor,
                'approvals.delete'
            );

            $workflow = DB::table('approval_workflows')
                ->where('code', $code)
                ->lockForUpdate()
                ->first();

            abort_unless($workflow, 404);

            $version = DB::table(
                'approval_workflow_versions'
            )
                ->where(
                    'approval_workflow_id',
                    $workflow->id
                )
                ->where('version', $versionNumber)
                ->lockForUpdate()
                ->first();

            abort_unless($version, 404);

            if ($version->status !== 'draft') {
                throw ValidationException::withMessages([
                    'version' =>
                        'Published versions cannot be deleted.',
                ]);
            }

            $hasRequests = DB::table('approval_requests')
                ->where(
                    'approval_workflow_version_id',
                    $version->id
                )
                ->exists();

            abort_if($hasRequests, 409);

            DB::table('approval_workflow_steps')
                ->where(
                    'approval_workflow_version_id',
                    $version->id
                )
                ->delete();

            DB::table('approval_workflow_versions')
                ->where('id', $version->id)
                ->delete();

            $this->securityEvents->record(
                $request,
                'approval.workflow.draft.discarded',
                'medium',
                'success',
                $actor
            );

        }, 3);
    }

    private function authorizeActor(
        Request $request,
        User $actor,
        string $permission
    ): User {
        $actor = User::query()
            ->whereKey($actor->id)
            ->lockForUpdate()
            ->firstOrFail();

        abort_unless(
            $actor->isActive()
            && $actor->email_verified_at !== null
            && $actor->hasRole('super_admin')
            && $actor->can($permission)
            && $this->sessionSecurity->isValid(
                $request,
                $actor
            ),
            403
        );

        return $actor;
    }
}