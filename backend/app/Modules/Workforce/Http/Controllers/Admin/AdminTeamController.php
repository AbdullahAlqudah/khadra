<?php

namespace App\Modules\Workforce\Http\Controllers\Admin;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Workforce\Enums\TeamRole;
use App\Modules\Workforce\Enums\TeamStatus;
use App\Modules\Workforce\Models\Department;
use App\Modules\Workforce\Services\AdminTeamService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminTeamController
{
    public function __construct(private readonly AdminTeamService $teams) {}

    public function index(Request $request, Organization $organization)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(TeamStatus::values())],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return ApiResponse::success($this->teams->teams($organization)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('name_en')->orderBy('id')->paginate(20));
    }

    public function store(Request $request, Organization $organization)
    {
        $data = $request->validate([
            'department_public_id' => ['required', 'ulid'],
            'branch_public_id' => ['nullable', 'ulid'],
            'code' => ['required', 'alpha_dash:ascii', 'max:50'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'team_type' => ['required', Rule::in(['field', 'operational'])],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        return ApiResponse::success($this->teams->store($organization, $data), 'Team created.', 201);
    }

    public function departments(Request $request, Organization $organization)
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);

        return ApiResponse::success(Department::query()
            ->where('organization_id', $organization->id)
            ->where('is_active', true)
            ->orderBy('name_en')->orderBy('id')
            ->paginate(20, ['public_id', 'name_ar', 'name_en']));
    }

    public function members(Request $request, Organization $organization, string $teamPublicId)
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);
        $team = $this->teams->teams($organization)->where('public_id', $teamPublicId)->firstOrFail();

        return ApiResponse::success($team->members()
            ->with('employee:id,public_id,employee_number')
            ->orderByDesc('joined_at')->orderByDesc('id')->paginate(20));
    }

    public function join(Request $request, Organization $organization, string $teamPublicId)
    {
        $data = $request->validate([
            'employee_public_id' => ['required', 'ulid'],
            'team_role' => ['required', Rule::in(TeamRole::values())],
            'joined_at' => ['required', 'date_format:Y-m-d'],
        ]);

        return ApiResponse::success($this->teams->join($organization, $teamPublicId, $data), 'Employee added to team.', 201);
    }

    public function end(Request $request, Organization $organization, string $teamPublicId, int $memberId)
    {
        $today = now(config('app.workforce_timezone'))->toDateString();
        $data = $request->validate(['left_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today]]);

        return ApiResponse::success($this->teams->end($organization, $teamPublicId, $memberId, $data['left_at']));
    }
}
