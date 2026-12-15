<?php

namespace App\Shared\Services\Authorization;

use App\Models\User;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrganizationRoleManagementService
{
    private const ALLOWED_ROLES = [
        'employee',
        'department_manager',
        'supervisor',
        'agricultural_expert',
        'accountant',
        'quality_inspector',
        'support_agent',
    ];

    public function __construct(
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function index(
        string $organizationPublicId
    ): LengthAwarePaginator {
        $organization = DB::table('organizations')
            ->where('public_id', $organizationPublicId)
            ->whereNull('deleted_at')
            ->first();

        abort_unless($organization, 404);

        return DB::table('authorization_scopes as scopes')
            ->join('users', 'users.id', '=', 'scopes.user_id')
            ->join('roles', 'roles.id', '=', 'scopes.role_id')
            ->where('scopes.scope_type', 'organization')
            ->where('scopes.resource_type', 'organization')
            ->where('scopes.resource_id', $organization->id)
            ->select([
                'scopes.public_id',
                'users.public_id as user_public_id',
                'users.name as user_name',
                'roles.name as role',
                'scopes.starts_at',
                'scopes.expires_at',
                'scopes.revoked_at',
                'scopes.revocation_reason',
                'scopes.is_active',
                'scopes.created_at',
                'scopes.updated_at',
            ])
            ->orderByDesc('scopes.id')
            ->paginate(20);
    }

    public function availableRoles(): array
    {
        return DB::table('roles')
            ->where('guard_name', 'web')
            ->whereIn('name', self::ALLOWED_ROLES)
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    public function grant(
        Request $request,
        User $actor,
        string $organizationPublicId,
        array $data
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $organizationPublicId,
            $data
        ): array {
            $actor = $this->authorizeActor(
                $request,
                $actor
            );

            $target = User::query()
                ->where('public_id', $data['user_public_id'])
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $target->id === $actor->id,
                403,
                'Self-assignment is prohibited.'
            );

            abort_unless(
                $target->isActive()
                && $target->email_verified_at !== null,
                422,
                'Target account is unavailable.'
            );

            $organization = DB::table('organizations')
                ->where('public_id', $organizationPublicId)
                ->where('status', 'active')
                ->where('verification_status', 'verified')
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            abort_unless($organization, 404);

            $membership = DB::table('organization_members')
                ->where('organization_id', $organization->id)
                ->where('user_id', $target->id)
                ->where('status', 'active')
                ->whereNull('left_at')
                ->lockForUpdate()
                ->first();

            abort_unless(
                $membership,
                422,
                'An active organization membership is required.'
            );

            abort_unless(
                in_array(
                    $data['role'],
                    self::ALLOWED_ROLES,
                    true
                ),
                422,
                'Role cannot be assigned within an organization.'
            );

            $role = DB::table('roles')
                ->where('name', $data['role'])
                ->where('guard_name', 'web')
                ->lockForUpdate()
                ->first();

            abort_unless($role, 422);

            $key = [
                'user_id' => $target->id,
                'role_id' => $role->id,
                'scope_type' => 'organization',
                'resource_type' => 'organization',
                'resource_id' => $organization->id,
            ];

            $existing = DB::table('authorization_scopes')
                ->where($key)
                ->lockForUpdate()
                ->first();

            $publicId = $existing
                ? $existing->public_id
                : (string) Str::ulid();

            $values = [
                'granted_by_user_id' => $actor->id,
                'starts_at' => now(),
                'expires_at' => $data['expires_at'] ?? null,
                'revoked_at' => null,
                'revoked_by_user_id' => null,
                'revocation_reason' => null,
                'is_active' => true,
                'updated_at' => now(),
            ];

            if ($existing) {
                DB::table('authorization_scopes')
                    ->where('id', $existing->id)
                    ->update($values);
            } else {
                DB::table('authorization_scopes')
                    ->insert(array_merge(
                        $key,
                        $values,
                        [
                            'public_id' => $publicId,
                            'created_at' => now(),
                        ]
                    ));
            }

            $this->securityEvents->record(
                $request,
                'authorization.scope.granted',
                'high',
                'success',
                $actor
            );

            return [
                'public_id' => $publicId,
                'organization_public_id' =>
                    $organization->public_id,
                'user_public_id' => $target->public_id,
                'role' => $role->name,
                'expires_at' => $values['expires_at'],
                'is_active' => true,
            ];

        }, 3);
    }

    public function revoke(
        Request $request,
        User $actor,
        string $organizationPublicId,
        string $scopePublicId,
        string $reason
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $organizationPublicId,
            $scopePublicId,
            $reason
        ): array {
            $actor = $this->authorizeActor(
                $request,
                $actor
            );

            $organization = DB::table('organizations')
                ->where('public_id', $organizationPublicId)
                ->lockForUpdate()
                ->first();

            abort_unless($organization, 404);

            $scope = DB::table('authorization_scopes')
                ->where('public_id', $scopePublicId)
                ->where('scope_type', 'organization')
                ->where('resource_type', 'organization')
                ->where('resource_id', $organization->id)
                ->lockForUpdate()
                ->first();

            abort_unless($scope, 404);

            if ($scope->revoked_at !== null) {
                return [
                    'public_id' => $scope->public_id,
                    'is_active' => false,
                    'revoked_at' => $scope->revoked_at,
                ];
            }

            $now = now();

            DB::table('authorization_scopes')
                ->where('id', $scope->id)
                ->update([
                    'is_active' => false,
                    'revoked_at' => $now,
                    'revoked_by_user_id' => $actor->id,
                    'revocation_reason' => $reason,
                    'updated_at' => $now,
                ]);

            $this->securityEvents->record(
                $request,
                'authorization.scope.revoked',
                'high',
                'success',
                $actor
            );

            return [
                'public_id' => $scope->public_id,
                'is_active' => false,
                'revoked_at' => $now,
            ];

        }, 3);
    }

    private function authorizeActor(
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
            && $actor->hasRole('super_admin')
            && $actor->can('roles.update')
            && $actor->securitySetting
                ?->hasTwoFactorEnabled() === true
            && $this->sessionSecurity->isValid(
                $request,
                $actor
            ),
            403
        );

        return $actor;
    }
}