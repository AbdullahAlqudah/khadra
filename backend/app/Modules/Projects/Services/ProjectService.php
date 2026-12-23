<?php

namespace App\Modules\Projects\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProjectService
{
    private function insert(string $table, array $data, bool $public = false): int
    {
        if ($public) {
            $data['public_id'] = (string) Str::ulid();
        }

        return DB::table($table)->insertGetId([
            ...$data,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function project(string $id, bool $lock = false): object
    {
        return DB::table('agricultural_projects')
            ->where('public_id', $id)
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->firstOrFail();
    }

    private function tasks(int $projectId)
    {
        return DB::table('project_tasks as t')
            ->join('project_phases as p', 'p.id', '=', 't.project_phase_id')
            ->where('p.project_id', $projectId)
            ->select('t.*');
    }

    private function log(int $project, int $actor, string $event, string $description): void
    {
        $this->insert('project_progress_logs', [
            'project_id' => $project,
            'actor_user_id' => $actor,
            'event_type' => $event,
            'description' => $description,
        ]);
    }

    public function index(array $input)
    {
        $data = Validator::make($input, [
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:draft,active,on_hold,completed,cancelled'],
        ])->validate();

        return DB::table('agricultural_projects')
            ->when($data['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($data['search'] ?? null, function ($q, $value) {
                $q->where(function ($nested) use ($value) {
                    $nested->where('name_ar', 'like', "%{$value}%")
                        ->orWhere('name_en', 'like', "%{$value}%")
                        ->orWhere('reference', 'like', "%{$value}%");
                });
            })
            ->latest('id')
            ->paginate(20);
    }

    public function create(int $actor, array $input): object
    {
        $data = Validator::make($input, [
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
            'reference' => [
                'required', 'string', 'max:80',
                Rule::unique('agricultural_projects', 'reference')
                    ->where('organization_id', $input['organization_id'] ?? 0),
            ],
            'name_ar' => ['required', 'string', 'max:200'],
            'name_en' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            'project_type' => ['required', 'in:landscaping,farming,irrigation,nursery,maintenance,other'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'budget' => ['required', 'numeric', 'min:0', 'max:999999999999', 'decimal:0,3'],
            'currency_code' => ['required', 'regex:/^[A-Z]{3}$/'],
        ])->validate();

        return DB::transaction(function () use ($actor, $data) {
            $id = $this->insert('agricultural_projects', [
                ...$data,
                'created_by' => $actor,
                'status' => 'draft',
            ], true);

            $this->log($id, $actor, 'created', 'Project created');

            return DB::table('agricultural_projects')->find($id);
        });
    }

    public function show(string $id): array
    {
        $project = $this->project($id);

        $total = $this->tasks($project->id)->count();

        $completed = $this->tasks($project->id)
            ->where('t.status', 'completed')->count();

        $expenses = DB::table('project_expenses')
            ->where('project_id', $project->id);

        return [
            'project' => $project,
            'service_execution' => app(
                \App\Modules\Services\Services\ServiceExecutionService::class
            )->projectContext((int) $project->id),
            'metrics' => [
                'tasks' => $total,
                'completed_tasks' => $completed,
                'progress_percent' => $total
                    ? round($completed / $total * 100, 2)
                    : 0,
                'recorded_expenses' => (string) (clone $expenses)->sum('amount'),
            ],
            'phases' => DB::table('project_phases')
                ->where('project_id', $project->id)
                ->orderBy('sort_order')->get(),
            'tasks' => $this->tasks($project->id)->get(),
            'teams' => DB::table('project_team_assignments as a')
                ->join('teams as t', 't.id', '=', 'a.team_id')
                ->where('a.project_id', $project->id)
                ->select('a.id', 'a.team_id', 't.name_ar', 't.name_en', 't.status')
                ->get(),
            'assignments' => DB::table('project_task_assignments as a')
                ->join('project_tasks as t', 't.id', '=', 'a.project_task_id')
                ->join('project_phases as p', 'p.id', '=', 't.project_phase_id')
                ->join('team_members as m', 'm.id', '=', 'a.team_member_id')
                ->where('p.project_id', $project->id)
                ->select('a.id', 'a.project_task_id', 'a.team_member_id', 'm.employee_id', 'm.status')
                ->get(),
            'materials' => DB::table('project_materials')
                ->where('project_id', $project->id)->get(),
            'expenses' => $expenses->latest('id')->limit(100)->get(),
            'logs' => DB::table('project_progress_logs')
                ->where('project_id', $project->id)
                ->latest('id')->limit(100)->get(),
        ];
    }

    public function action(int $actor, string $id, string $action, array $input): array
    {
        return DB::transaction(function () use ($actor, $id, $action, $input) {
            $project = $this->project($id, true);

            abort_if(in_array($project->status, ['completed', 'cancelled'], true), 409);

            if ($action !== 'status') {
                abort_unless(in_array($project->status, ['draft', 'active'], true), 409);
            }

            match ($action) {
                'phase' => $this->phase($project, $input),
                'task' => $this->task($project, $input),
                'task-status' => $this->taskStatus($project, $input),
                'team' => $this->assignTeam($project, $actor, $input),
                'assignment' => $this->assignMember($project, $actor, $input),
                'material' => $this->material($project, $input),
                'expense' => $this->expense($project, $actor, $input),
                'status' => $this->status($project, $input),
                'note' => $this->note($project, $actor, $input),
                default => abort(404),
            };

            if ($action !== 'note') {
                $this->log($project->id, $actor, $action, 'Project operation: '.$action);
            }

            return $this->show($id);
        }, 3);
    }

    private function phase(object $project, array $input): void
    {
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:200'],
            'sort_order' => ['required', 'integer', 'between:0,10000'],
            'due_on' => ['nullable', 'date_format:Y-m-d'],
        ])->validate();

        $this->insert('project_phases', [
            ...$data,
            'project_id' => $project->id,
        ], true);
    }

    private function task(object $project, array $input): void
    {
        $data = Validator::make($input, [
            'project_phase_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'due_on' => ['nullable', 'date_format:Y-m-d'],
        ])->validate();

        abort_unless(
            DB::table('project_phases')
                ->where('id', $data['project_phase_id'])
                ->where('project_id', $project->id)->exists(),
            404
        );

        $this->insert('project_tasks', [
            ...$data,
            'status' => 'pending',
        ], true);
    }

    private function taskStatus(object $project, array $input): void
    {
        abort_unless($project->status === 'active', 409);

        $data = Validator::make($input, [
            'task_id' => ['required', 'integer'],
            'status' => ['required', 'in:pending,in_progress,completed'],
        ])->validate();

        $task = $this->tasks($project->id)
            ->where('t.id', $data['task_id'])->firstOrFail();

        $allowed = [
            'pending' => ['in_progress'],
            'in_progress' => ['pending', 'completed'],
            'completed' => [],
        ];

        abort_unless(
            in_array($data['status'], $allowed[$task->status] ?? [], true),
            409
        );

        DB::table('project_tasks')->where('id', $task->id)->update([
            'status' => $data['status'],
            'completed_at' => $data['status'] === 'completed' ? now() : null,
            'updated_at' => now(),
        ]);
    }

    private function assignTeam(object $project, int $actor, array $input): void
    {
        $data = Validator::make($input, [
            'team_id' => ['required', 'integer'],
        ])->validate();

        $team = DB::table('teams as t')
            ->join('departments as d', 'd.id', '=', 't.department_id')
            ->where('d.organization_id', $project->organization_id)
            ->where('d.is_active', true)
            ->where('t.id', $data['team_id'])
            ->where('t.status', 'active')
            ->first(['t.id']);

        abort_unless($team, 404);

        DB::table('project_team_assignments')->insertOrIgnore([
            'project_id' => $project->id,
            'team_id' => $data['team_id'],
            'assigned_by' => $actor,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function assignMember(object $project, int $actor, array $input): void
    {
        $data = Validator::make($input, [
            'project_task_id' => ['required', 'integer'],
            'team_member_id' => ['required', 'integer'],
        ])->validate();

        $task = $this->tasks($project->id)
            ->where('t.id', $data['project_task_id'])->firstOrFail();

        abort_if($task->status === 'completed', 409);

        $member = DB::table('team_members as m')
            ->join('project_team_assignments as a', 'a.team_id', '=', 'm.team_id')
            ->join('teams as t', 't.id', '=', 'm.team_id')
            ->join('departments as d', 'd.id', '=', 't.department_id')
            ->join('employees as e', 'e.id', '=', 'm.employee_id')
            ->join('organization_members as om', 'om.id', '=', 'e.organization_member_id')
            ->where('d.organization_id', $project->organization_id)
            ->where('d.is_active', true)
            ->where('om.organization_id', $project->organization_id)
            ->where('om.status', 'active')
            ->whereNotNull('om.joined_at')
            ->whereNull('om.left_at')
            ->where('e.status', 'active')
            ->where('a.project_id', $project->id)
            ->where('m.id', $data['team_member_id'])
            ->where('m.status', 'active')
            ->where('t.status', 'active')
            ->whereDate('m.joined_at', '<=', today())
            ->where(function ($q) {
                $q->whereNull('m.left_at')
                    ->orWhereDate('m.left_at', '>', today());
            })
            ->select('m.*')->firstOrFail();

        DB::table('project_task_assignments')->insertOrIgnore([
            'project_task_id' => $task->id,
            'team_member_id' => $member->id,
            'assigned_by' => $actor,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function material(object $project, array $input): void
    {
        $data = Validator::make($input, [
            'inventory_item_id' => ['required', 'integer'],
            'required_milli' => ['required', 'integer', 'between:1,1000000000000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        DB::table('inventory_items')
            ->where('id', $data['inventory_item_id'])
            ->where('organization_id', $project->organization_id)
            ->where('is_active', true)->firstOrFail();

        $existing = DB::table('project_materials')
            ->where('project_id', $project->id)
            ->where('inventory_item_id', $data['inventory_item_id']);

        if ($existing->exists()) {
            $existing->update([
                'required_milli' => $data['required_milli'],
                'notes' => $data['notes'] ?? null,
                'updated_at' => now(),
            ]);

            return;
        }

        $this->insert('project_materials', [
            ...$data,
            'project_id' => $project->id,
        ], true);
    }

    private function expense(object $project, int $actor, array $input): void
    {
        abort_unless($project->status === 'active', 409);

        $data = Validator::make($input, [
            'category' => ['required', 'in:materials,labor,transport,equipment,services,other'],
            'amount' => ['required', 'numeric', 'min:0.001', 'max:999999999999', 'decimal:0,3'],
            'expense_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:5000'],
            'request_key' => ['required', 'uuid'],
        ])->validate();

        $existing = DB::table('project_expenses')
            ->where('project_id', $project->id)
            ->where('request_key', $data['request_key'])
            ->first();

        if ($existing) {
            abort_unless(
                $existing->category === $data['category'] &&
                $existing->description === $data['description'] &&
                $existing->expense_date === $data['expense_date'] &&
                (float) $existing->amount === (float) $data['amount'] &&
                (int) $existing->created_by === $actor,
                409
            );

            return;
        }

        $this->insert('project_expenses', [
            ...$data,
            'project_id' => $project->id,
            'created_by' => $actor,
        ], true);
    }

    private function status(object $project, array $input): void
    {
        $data = Validator::make($input, [
            'status' => ['required', 'in:active,on_hold,completed,cancelled'],
        ])->validate();

        $allowed = [
            'draft' => ['active', 'cancelled'],
            'active' => ['on_hold', 'completed'],
            'on_hold' => ['active'],
        ];

        abort_unless(
            in_array($data['status'], $allowed[$project->status] ?? [], true),
            409
        );

        app(
            \App\Modules\Services\Services\ServiceExecutionService::class
        )->assertProjectStatus(
            (int) $project->id,
            $data['status']
        );

        if ($data['status'] === 'completed') {
            abort_unless(
                $this->tasks($project->id)->exists() &&
                !$this->tasks($project->id)->where('t.status', '!=', 'completed')->exists(),
                422,
                'Complete all project tasks first.'
            );
        }

        DB::table('agricultural_projects')->where('id', $project->id)->update([
            'status' => $data['status'],
            'updated_at' => now(),
        ]);
    }

    private function note(object $project, int $actor, array $input): void
    {
        $data = Validator::make($input, [
            'description' => ['required', 'string', 'max:5000'],
        ])->validate();

        $this->log($project->id, $actor, 'note', $data['description']);
    }

    public function options(string $id): array
    {
        $project = $this->project($id);

        return [
            'teams' => DB::table('teams as t')
                ->join('departments as d', 'd.id', '=', 't.department_id')
                ->where('d.organization_id', $project->organization_id)
                ->where('d.is_active', true)
                ->where('t.status', 'active')
                ->select('t.id', 't.name_ar', 't.name_en')
                ->orderBy('t.name_en')->limit(200)->get(),

            'members' => DB::table('team_members as m')
                ->join('project_team_assignments as a', 'a.team_id', '=', 'm.team_id')
                ->join('teams as t', 't.id', '=', 'm.team_id')
                ->join('departments as d', 'd.id', '=', 't.department_id')
                ->join('employees as e', 'e.id', '=', 'm.employee_id')
                ->join('organization_members as om', 'om.id', '=', 'e.organization_member_id')
                ->where('d.organization_id', $project->organization_id)
                ->where('d.is_active', true)
                ->where('om.organization_id', $project->organization_id)
                ->where('om.status', 'active')
                ->whereNotNull('om.joined_at')
                ->whereNull('om.left_at')
                ->where('e.status', 'active')
                ->where('a.project_id', $project->id)
                ->where('m.status', 'active')
                ->where('t.status', 'active')
                ->whereDate('m.joined_at', '<=', today())
                ->where(function ($q) {
                    $q->whereNull('m.left_at')
                        ->orWhereDate('m.left_at', '>', today());
                })
                ->select('m.id', 'm.employee_id', 'm.team_id', 'm.team_role')
                ->limit(500)->get(),

            'inventory' => DB::table('inventory_items as i')
                ->join('product_variants as v', 'v.id', '=', 'i.product_variant_id')
                ->where('i.organization_id', $project->organization_id)
                ->where('i.is_active', true)
                ->select('i.id', 'v.sku', 'v.name_ar', 'v.name_en')
                ->limit(200)->get(),
        ];
    }
}