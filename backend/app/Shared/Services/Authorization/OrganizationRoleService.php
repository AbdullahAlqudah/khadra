<?php

namespace App\Shared\Services\Authorization;

use App\Models\User;
use App\Modules\Identity\Models\AuthorizationScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrganizationRoleService
{
    public function __construct(
        private readonly ScopedAuthorizationService $authorization
    ) {}

    public function roles(
        User $actor,
        int $organizationId
    ): Collection {
        if (!$this->authorization->canOperate(
            $actor,
            $organizationId
        )) {
            return collect();
        }

        return AuthorizationScope::query()
            ->effective()
            ->ofType('organization')
            ->forResource('organization', $organizationId)
            ->where('user_id', $actor->id)
            ->join(
                'roles',
                'roles.id',
                '=',
                'authorization_scopes.role_id'
            )
            ->where('roles.guard_name', 'web')
            ->whereNotIn('roles.name', [
                'admin',
                'super_admin',
            ])
            ->select([
                'roles.id',
                'roles.name',
            ])
            ->distinct()
            ->get();
    }

    public function hasRole(
        User $actor,
        int $organizationId,
        int $roleId
    ): bool {
        return $this->roles(
            $actor,
            $organizationId
        )->contains(
            fn (object $role): bool =>
                (int) $role->id === $roleId
        );
    }

    public function hasPermission(
        User $actor,
        int $organizationId,
        string $permission
    ): bool {
        $roleIds = $this->roles(
            $actor,
            $organizationId
        )->pluck('id');

        if ($roleIds->isEmpty()) {
            return false;
        }

        return DB::table('role_has_permissions')
            ->join(
                'permissions',
                'permissions.id',
                '=',
                'role_has_permissions.permission_id'
            )
            ->whereIn(
                'role_has_permissions.role_id',
                $roleIds
            )
            ->where('permissions.guard_name', 'web')
            ->where('permissions.name', $permission)
            ->exists();
    }

    public function permissions(
        User $actor,
        int $organizationId
    ): array {
        $roleIds = $this->roles(
            $actor,
            $organizationId
        )->pluck('id');

        return DB::table('role_has_permissions')
            ->join(
                'permissions',
                'permissions.id',
                '=',
                'role_has_permissions.permission_id'
            )
            ->whereIn(
                'role_has_permissions.role_id',
                $roleIds
            )
            ->where('permissions.guard_name', 'web')
            ->distinct()
            ->orderBy('permissions.name')
            ->pluck('permissions.name')
            ->all();
    }
}