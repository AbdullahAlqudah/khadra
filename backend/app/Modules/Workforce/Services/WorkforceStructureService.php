<?php

namespace App\Modules\Workforce\Services;

use App\Models\User;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WorkforceStructureService
{
    private const ORGANIZATION_PUBLIC_ID =
        '01KHADRA000000000000000001';

    public function __construct(
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    private function organizationId(bool $lock = false): int
    {
        $query = DB::table('organizations')
            ->where('public_id', self::ORGANIZATION_PUBLIC_ID)
            ->where('status', 'active')
            ->whereNull('deleted_at');

        if ($lock) {
            $query->lockForUpdate();
        }

        $organization = $query->first();

        abort_unless($organization, 503);

        return (int) $organization->id;
    }

    private function query(
        string $module,
        int $organizationId
    ): Builder {
        return match ($module) {
            'departments' => DB::table('departments')
                ->where('organization_id', $organizationId),

            'positions' => DB::table('positions')
                ->whereIn(
                    'department_id',
                    DB::table('departments')
                        ->where('organization_id', $organizationId)
                        ->select('id')
                ),

            'branches' => DB::table('branches')
                ->where('organization_id', $organizationId)
                ->whereNull('partner_id')
                ->whereNull('deleted_at'),

            default => abort(404),
        };
    }

    private function fields(string $module): array
    {
        return match ($module) {
            'departments' => [
                'public_id',
                'code',
                'name_ar',
                'name_en',
                'description_ar',
                'description_en',
                'is_active',
                'created_at',
                'updated_at',
            ],

            'positions' => [
                'public_id',
                'code',
                'title_ar',
                'title_en',
                'description_ar',
                'description_en',
                'job_level',
                'is_managerial',
                'is_active',
                'created_at',
                'updated_at',
            ],

            'branches' => [
                'public_id',
                'branch_code',
                'name_ar',
                'name_en',
                'branch_type',
                'phone',
                'email',
                'is_headquarters',
                'status',
                'opened_at',
                'closed_at',
                'created_at',
                'updated_at',
            ],

            default => abort(404),
        };
    }

    private function response(
        string $module,
        object $record
    ): array {
        $result = array_intersect_key(
            (array) $record,
            array_flip($this->fields($module))
        );

        foreach ([
            'is_active',
            'is_managerial',
            'is_headquarters',
        ] as $field) {
            if (array_key_exists($field, $result)) {
                $result[$field] = (bool) $result[$field];
            }
        }

        if ($module === 'departments') {
            $result['parent_public_id'] = $record->parent_id
                ? DB::table('departments')
                    ->where('id', $record->parent_id)
                    ->value('public_id')
                : null;
        }

        if ($module === 'positions') {
            $department = DB::table('departments')
                ->where('id', $record->department_id)
                ->first();

            $result['department_public_id'] =
                $department?->public_id;

            $result['department_name_ar'] =
                $department?->name_ar;

            $result['department_name_en'] =
                $department?->name_en;
        }

        return $result;
    }

    private function authorize(
        Request $request,
        string $permission
    ): User {
        $actor = User::query()
            ->whereKey($request->user()->id)
            ->lockForUpdate()
            ->firstOrFail();

        abort_unless(
            $actor->isActive()
            && $actor->email_verified_at !== null
            && $actor->can($permission)
            && $this->sessionSecurity->isValid(
                $request,
                $actor
            ),
            403
        );

        return $actor;
    }

    public function index(
        string $module,
        array $filters
    ): array {
        $organizationId = $this->organizationId();

        $query = $this->query($module, $organizationId);

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $columns = match ($module) {
                'departments' => [
                    'code', 'name_ar', 'name_en',
                ],
                'positions' => [
                    'code', 'title_ar', 'title_en',
                ],
                'branches' => [
                    'branch_code', 'name_ar', 'name_en',
                ],
            };

            $query->where(function ($query) use (
                $columns,
                $search
            ) {
                foreach ($columns as $column) {
                    $query->orWhere(
                        $column,
                        'like',
                        $search
                    );
                }
            });
        }

        if (isset($filters['active'])) {
            if ($module === 'branches') {
                $query->where(
                    'status',
                    $filters['active']
                        ? 'active'
                        : 'inactive'
                );
            } else {
                $query->where(
                    'is_active',
                    (bool) $filters['active']
                );
            }
        }

        $records = $query
            ->orderByDesc('id')
            ->paginate(20);

        return [
            'items' => $records->getCollection()
                ->map(
                    fn ($record) =>
                        $this->response($module, $record)
                )
                ->values(),

            'meta' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
            ],
        ];
    }

    public function show(
        string $module,
        string $publicId
    ): array {
        $record = $this->query(
            $module,
            $this->organizationId()
        )
            ->where('public_id', $publicId)
            ->first();

        abort_unless($record, 404);

        return $this->response($module, $record);
    }

    private function invalid(
        string $field,
        string $message
    ): never {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }

    private function resolveDepartment(
        int $organizationId,
        string $publicId
    ): object {
        $department = $this->query(
            'departments',
            $organizationId
        )
            ->where('public_id', $publicId)
            ->lockForUpdate()
            ->first();

        if (!$department || !$department->is_active) {
            $this->invalid(
                'department_public_id',
                'An active internal department is required.'
            );
        }

        return $department;
    }

    private function validateParent(
        int $organizationId,
        ?string $parentPublicId,
        ?int $currentId
    ): ?int {
        if (!$parentPublicId) {
            return null;
        }

        $parent = $this->resolveDepartment(
            $organizationId,
            $parentPublicId
        );

        $parentId = (int) $parent->id;
        $cursor = $parent;
        $visited = [];

        while ($cursor) {
            $id = (int) $cursor->id;

            if (
                $id === $currentId
                || isset($visited[$id])
            ) {
                $this->invalid(
                    'parent_public_id',
                    'Circular department hierarchy is prohibited.'
                );
            }

            $visited[$id] = true;

            if (!$cursor->parent_id) {
                break;
            }

            $cursor = $this->query(
                'departments',
                $organizationId
            )
                ->where('id', $cursor->parent_id)
                ->lockForUpdate()
                ->first();

            if (!$cursor) {
                $this->invalid(
                    'parent_public_id',
                    'Invalid department hierarchy.'
                );
            }
        }

        return $parentId;
    }

    public function save(
        Request $request,
        string $module,
        array $data,
        ?string $publicId = null
    ): array {
        return DB::transaction(function () use (
            $request,
            $module,
            $data,
            $publicId
        ) {
            $permissionModule = $module === 'branches'
                ? 'organizations'
                : $module;

            $action = $publicId ? 'update' : 'create';

            $actor = $this->authorize(
                $request,
                $permissionModule . '.' . $action
            );

            $organizationId = $this->organizationId(true);

            $record = $publicId
                ? $this->query($module, $organizationId)
                    ->where('public_id', $publicId)
                    ->lockForUpdate()
                    ->first()
                : null;

            if ($publicId) {
                abort_unless($record, 404);
            }

            $values = [];

            if ($module === 'departments') {
                $values = [
                    'organization_id' => $organizationId,

                    'parent_id' => $this->validateParent(
                        $organizationId,
                        $data['parent_public_id'] ?? null,
                        $record ? (int) $record->id : null
                    ),

                    'code' => strtoupper(trim($data['code'])),
                    'name_ar' => $data['name_ar'],
                    'name_en' => $data['name_en'],
                    'description_ar' =>
                        $data['description_ar'] ?? null,
                    'description_en' =>
                        $data['description_en'] ?? null,
                ];

                $duplicate = $this->query(
                    $module,
                    $organizationId
                )
                    ->where('code', $values['code'])
                    ->when(
                        $record,
                        fn ($query) =>
                            $query->where('id', '!=', $record->id)
                    )
                    ->exists();

                if ($duplicate) {
                    $this->invalid(
                        'code',
                        'Department code already exists.'
                    );
                }
            }

            if ($module === 'positions') {
                $department = $this->resolveDepartment(
                    $organizationId,
                    $data['department_public_id']
                );

                $values = [
                    'department_id' => $department->id,
                    'code' => strtoupper(trim($data['code'])),
                    'title_ar' => $data['title_ar'],
                    'title_en' => $data['title_en'],
                    'description_ar' =>
                        $data['description_ar'] ?? null,
                    'description_en' =>
                        $data['description_en'] ?? null,
                    'job_level' => $data['job_level'] ?? null,
                    'is_managerial' =>
                        (bool) ($data['is_managerial'] ?? false),
                ];

                if (
                    $record
                    && (int) $record->department_id
                        !== (int) $department->id
                    && DB::table('employee_assignments')
                        ->where('position_id', $record->id)
                        ->exists()
                ) {
                    $this->invalid(
                        'department_public_id',
                        'Assigned positions cannot be moved between departments.'
                    );
                }

                $duplicate = DB::table('positions')
                    ->where('department_id', $department->id)
                    ->where('code', $values['code'])
                    ->when(
                        $record,
                        fn ($query) =>
                            $query->where('id', '!=', $record->id)
                    )
                    ->exists();

                if ($duplicate) {
                    $this->invalid(
                        'code',
                        'Position code already exists in this department.'
                    );
                }
            }

            if ($module === 'branches') {
                $values = [
                    'organization_id' => $organizationId,
                    'partner_id' => null,
                    'branch_code' =>
                        strtoupper(trim($data['branch_code'])),
                    'name_ar' => $data['name_ar'],
                    'name_en' => $data['name_en'] ?? null,
                    'branch_type' => $data['branch_type'],
                    'phone' => $data['phone'] ?? null,
                    'email' => $data['email'] ?? null,
                    'is_headquarters' =>
                        (bool) ($data['is_headquarters'] ?? false),
                ];

                $duplicate = DB::table('branches')
                    ->where('branch_code', $values['branch_code'])
                    ->when(
                        $record,
                        fn ($query) =>
                            $query->where('id', '!=', $record->id)
                    )
                    ->exists();

                if ($duplicate) {
                    $this->invalid(
                        'branch_code',
                        'Branch code already exists.'
                    );
                }

                if (
                    $values['is_headquarters']
                    && $this->query($module, $organizationId)
                        ->where('is_headquarters', true)
                        ->when(
                            $record,
                            fn ($query) =>
                                $query->where('id', '!=', $record->id)
                        )
                        ->exists()
                ) {
                    $this->invalid(
                        'is_headquarters',
                        'An existing headquarters must be changed first.'
                    );
                }
            }

            $values['updated_at'] = now();

            if ($record) {
                $this->query($module, $organizationId)
                    ->where('id', $record->id)
                    ->update($values);
            } else {
                $publicId = (string) Str::ulid();

                $values['public_id'] = $publicId;
                $values['created_at'] = now();

                if ($module === 'branches') {
                    $values['status'] = 'active';
                    $values['opened_at'] = now();
                } else {
                    $values['is_active'] = true;
                }

                DB::table($module)->insert($values);
            }

            $this->securityEvents->record(
                $request,
                'workforce.' . $module . '.' . $action,
                'info',
                'success',
                $actor
            );

            return $this->show($module, $publicId);
        }, 3);
    }

    private function hasAssignments(
        string $column,
        int $id
    ): bool {
        return DB::table('employee_assignments')
            ->where($column, $id)
            ->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', today());
            })
            ->exists();
    }

    public function changeStatus(
        Request $request,
        string $module,
        string $publicId,
        bool $active
    ): array {
        return DB::transaction(function () use (
            $request,
            $module,
            $publicId,
            $active
        ) {
            $permissionModule = $module === 'branches'
                ? 'organizations'
                : $module;

            $actor = $this->authorize(
                $request,
                $permissionModule . '.update'
            );

            $organizationId = $this->organizationId(true);

            $record = $this->query(
                $module,
                $organizationId
            )
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            if ($module === 'departments') {
                if (!$active) {
                    $hasChildren = DB::table('departments')
                        ->where('parent_id', $record->id)
                        ->where('is_active', true)
                        ->exists();

                    $hasPositions = DB::table('positions')
                        ->where('department_id', $record->id)
                        ->where('is_active', true)
                        ->exists();

                    $hasTeams = DB::table('teams')
                        ->where('department_id', $record->id)
                        ->where('status', 'active')
                        ->exists();

                    if ($hasChildren || $hasPositions || $hasTeams) {
                        $this->invalid(
                            'active',
                            'Deactivate dependent departments, positions and teams first.'
                        );
                    }
                }

                if ($active && $record->parent_id) {
                    $parentActive = $this->query(
                        'departments',
                        $organizationId
                    )
                        ->where('id', $record->parent_id)
                        ->where('is_active', true)
                        ->exists();

                    if (!$parentActive) {
                        $this->invalid(
                            'active',
                            'Parent department is inactive.'
                        );
                    }
                }
            }

            if ($module === 'positions') {
                if (
                    !$active
                    && $this->hasAssignments(
                        'position_id',
                        $record->id
                    )
                ) {
                    $this->invalid(
                        'active',
                        'Position has active or future assignments.'
                    );
                }

                if (
                    $active
                    && !$this->query(
                        'departments',
                        $organizationId
                    )
                        ->where('id', $record->department_id)
                        ->where('is_active', true)
                        ->exists()
                ) {
                    $this->invalid(
                        'active',
                        'Department is inactive.'
                    );
                }
            }

            if ($module === 'branches' && !$active) {
                $hasTeams = DB::table('teams')
                    ->where('branch_id', $record->id)
                    ->where('status', 'active')
                    ->exists();

                $hasSchedules = DB::table('employee_schedules')
                    ->where('branch_id', $record->id)
                    ->where('status', 'scheduled')
                    ->whereDate('work_date', '>=', today())
                    ->exists();

                if (
                    $record->is_headquarters
                    || $hasTeams
                    || $hasSchedules
                    || $this->hasAssignments(
                        'branch_id',
                        $record->id
                    )
                ) {
                    $this->invalid(
                        'active',
                        'Branch has operational dependencies.'
                    );
                }
            }

            $values = $module === 'branches'
                ? [
                    'status' => $active
                        ? 'active'
                        : 'inactive',
                ]
                : ['is_active' => $active];

            $values['updated_at'] = now();

            $this->query($module, $organizationId)
                ->where('id', $record->id)
                ->update($values);

            $this->securityEvents->record(
                $request,
                'workforce.' . $module . '.status_changed',
                'info',
                'success',
                $actor
            );

            return $this->show($module, $publicId);
        }, 3);
    }
}