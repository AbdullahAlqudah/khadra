<?php

namespace App\Modules\Reporting\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class AdminDashboardService
{
    public function __construct(
        private readonly AdminDashboardAccess $access
    ) {}

    public function overview(User $actor): array
    {
        abort_unless(
            $actor->hasAnyRole(['admin', 'super_admin']) &&
            $actor->can('dashboard.admin'),
            403
        );

        $sections = [
            'users' => [
                'total', 'active', 'pending', 'suspended',
                'email_verified', 'registered_this_month',
            ],

            'customers' => [
                'total', 'active', 'individual', 'organization',
            ],

            'organizations' => [
                'total', 'active', 'pending', 'verified',
            ],

            'partners' => [
                'total', 'active', 'pending', 'verified',
                'activities', 'pending_activities',
                'approved_activities',
            ],

            'verification' => [
                'total', 'draft', 'submitted', 'under_review',
                'changes_requested', 'approved', 'rejected',
                'expired', 'cancelled',
            ],

            'experts' => [
                'total', 'pending', 'verified', 'published',
            ],

            'workforce' => [
                'employees', 'active_employees',
                'departments', 'positions',
            ],
        ];

        $result = [];
        $availability = [];

        foreach ($sections as $section => $fields) {
            if (! $this->access->allows($actor, $section)) {
                $result[$section] = array_fill_keys($fields, null);
                $availability[$section] = 'restricted';

                continue;
            }

            $data = match ($section) {
                'users' => $this->users(),
                'customers' => $this->customers(),
                'organizations' => $this->organizations(),
                'partners' => $this->partners(),
                'verification' => $this->verification(),
                'experts' => $this->experts(),
                'workforce' => $this->workforce(),
            };

            $result[$section] = $data
                ?? array_fill_keys($fields, null);

            $availability[$section] = $data === null
                ? 'unavailable'
                : 'available';
        }

        $result['section_availability'] = $availability;
        $result['generated_at'] = now()->toISOString();

        return $result;
    }

    private function aggregate(
        Builder $query,
        array $conditions
    ): array {
        $query->selectRaw('COUNT(*) AS total');

        foreach ($conditions as $alias => $condition) {
            [$expression, $bindings] = $condition;

            $query->selectRaw(
                "COALESCE(SUM(CASE WHEN {$expression} THEN 1 ELSE 0 END), 0) AS {$alias}",
                $bindings
            );
        }

        $row = (array) $query->first();

        return array_map(
            static fn ($value): int => (int) $value,
            $row
        );
    }

    private function users(): array
    {
        return $this->aggregate(
            DB::table('users')->whereNull('deleted_at'),
            [
                'active' => ['status = ?', ['active']],
                'pending' => ['status = ?', ['pending']],
                'suspended' => ['status = ?', ['suspended']],
                'email_verified' => ['email_verified_at IS NOT NULL', []],
                'registered_this_month' => [
                    'created_at >= ?',
                    [now()->startOfMonth()],
                ],
            ]
        );
    }

    private function customers(): array
    {
        return $this->aggregate(
            DB::table('customers'),
            [
                'active' => ['status = ?', ['active']],
                'individual' => [
                    'customer_type = ?',
                    ['individual'],
                ],
                'organization' => [
                    'customer_type = ?',
                    ['organization'],
                ],
            ]
        );
    }

    private function organizations(): array
    {
        return $this->aggregate(
            DB::table('organizations')->whereNull('deleted_at'),
            [
                'active' => ['status = ?', ['active']],
                'pending' => ['status = ?', ['pending']],
                'verified' => [
                    'verification_status = ?',
                    ['verified'],
                ],
            ]
        );
    }

    private function partners(): array
    {
        $partners = $this->aggregate(
            DB::table('partners'),
            [
                'active' => ['status = ?', ['active']],
                'pending' => ['status = ?', ['pending']],
                'verified' => [
                    'verification_status = ?',
                    ['verified'],
                ],
            ]
        );

        $activities = $this->aggregate(
            DB::table('partner_activities'),
            [
                'pending_activities' => [
                    'approval_status = ?',
                    ['pending'],
                ],
                'approved_activities' => [
                    'approval_status = ?',
                    ['approved'],
                ],
            ]
        );

        return array_merge($partners, [
            'activities' => $activities['total'],
            'pending_activities' => $activities['pending_activities'],
            'approved_activities' => $activities['approved_activities'],
        ]);
    }

    private function verification(): array
    {
        $conditions = [];

        foreach ([
            'draft',
            'submitted',
            'under_review',
            'changes_requested',
            'approved',
            'rejected',
            'expired',
            'cancelled',
        ] as $status) {
            $conditions[$status] = ['status = ?', [$status]];
        }

        return $this->aggregate(
            DB::table('verification_requests'),
            $conditions
        );
    }

    private function experts(): array
    {
        return $this->aggregate(
            DB::table('expert_profiles')
                ->join(
                    'users',
                    'users.id',
                    '=',
                    'expert_profiles.user_id'
                )
                ->whereNull('users.deleted_at'),
            [
                'pending' => [
                    'expert_profiles.status = ?',
                    ['pending'],
                ],
                'verified' => [
                    'expert_profiles.verification_status = ?',
                    ['verified'],
                ],
                'published' => [
                    'expert_profiles.is_public = ?',
                    [true],
                ],
            ]
        );
    }

    private function workforce(): ?array
    {
        $organizationId = DB::table('organizations')
            ->where(
                'public_id',
                config('reporting.internal_organization_public_id')
            )
            ->whereNull('deleted_at')
            ->value('id');

        if ($organizationId === null) {
            return null;
        }

        $employees = $this->aggregate(
            DB::table('employees')
                ->join(
                    'organization_members',
                    'organization_members.id',
                    '=',
                    'employees.organization_member_id'
                )
                ->where(
                    'organization_members.organization_id',
                    $organizationId
                ),
            [
                'active' => [
                    'employees.status = ?',
                    ['active'],
                ],
            ]
        );

        return [
            'employees' => $employees['total'],

            'active_employees' => $employees['active'],

            'departments' => DB::table('departments')
                ->where('organization_id', $organizationId)
                ->count(),

            'positions' => DB::table('positions')
                ->join(
                    'departments',
                    'departments.id',
                    '=',
                    'positions.department_id'
                )
                ->where(
                    'departments.organization_id',
                    $organizationId
                )
                ->count(),
        ];
    }
}