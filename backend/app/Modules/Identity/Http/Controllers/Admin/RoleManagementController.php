<?php

namespace App\Modules\Identity\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Http\Responses\ApiResponse;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleManagementController
{
    public function __construct(
        private readonly SessionSecurityService $sessions,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function index(): JsonResponse
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->with('permissions:id,name')
            ->withCount('users')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => [
                'name' => $role->name,
                'users_count' => $role->users_count,
                'permissions' => $role->permissions
                    ->pluck('name')
                    ->sort()
                    ->values(),
            ]);

        return ApiResponse::success($roles);
    }

    public function permissions(): JsonResponse
    {
        return ApiResponse::success(
            Permission::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->pluck('name')
                ->values()
        );
    }

    public function updatePermissions(
        Request $request,
        string $roleName
    ): JsonResponse {
        abort_unless($roleName === 'admin', 403);

        $data = $request->validate([
            'permissions' => ['present', 'array', 'max:500'],
            'permissions.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('permissions', 'name')
                    ->where('guard_name', 'web'),
            ],
        ]);

        return DB::transaction(function () use (
            $request,
            $roleName,
            $data
        ) {
            $actor = User::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorizeSuperAdmin($request, $actor);

            $role = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->lockForUpdate()
                ->firstOrFail();

            $protectedPrefixes = [
                'roles.',
                'permissions.',
                'users.',
                'settings.',
                'approvals.',
            ];

            foreach ($data['permissions'] as $permission) {
                foreach ($protectedPrefixes as $prefix) {
                    abort_if(
                        str_starts_with($permission, $prefix)
                        && !in_array($permission, [
                            'users.view',
                            'users.update',
                            'roles.view',
                            'permissions.view',
                        ], true),
                        403,
                        'This permission is restricted.'
                    );
                }

                abort_if(
                    str_starts_with($permission, 'dashboard.')
                    && $permission !== 'dashboard.admin',
                    403
                );
            }

            $permissions = array_values(array_unique(array_merge(
                $data['permissions'],
                [
                    'dashboard.admin',
                    'profile.view',
                    'profile.update',
                    'account.manage_security',
                ]
            )));

            $role->syncPermissions($permissions);

            $users = $role->users()
                ->orderBy('users.id')
                ->get();

            foreach ($users as $user) {
                $this->sessions->incrementVersion($user);
                $user->tokens()->delete();
            }

            $this->securityEvents->record(
                $request,
                'admin.role.permissions_updated',
                'high',
                'success',
                $actor
            );

            return ApiResponse::success([
                'name' => $role->name,
                'permissions' => $permissions,
            ]);
        }, 3);
    }

    public function assignAdmin(
        Request $request,
        string $publicId
    ): JsonResponse {
        $data = $request->validate([
            'assigned' => ['required', 'boolean'],
        ]);

        return DB::transaction(function () use (
            $request,
            $publicId,
            $data
        ) {
            $actor = User::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorizeSuperAdmin($request, $actor);

            Role::query()
                ->where('name', 'admin')
                ->where('guard_name', 'web')
                ->lockForUpdate()
                ->firstOrFail();

            $user = User::query()
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($actor->id === $user->id, 403);

            abort_if($user->hasRole('super_admin'), 403);

            if ($data['assigned']) {
                abort_unless(
                    $user->isActive()
                    && $user->email_verified_at !== null,
                    422,
                    'The user must be active and verified.'
                );

                $user->assignRole('admin');
            } else {
                $user->removeRole('admin');
            }

            $this->sessions->incrementVersion($user);

            $user->tokens()->delete();

            $this->securityEvents->record(
                $request,
                'admin.user.role_updated',
                'high',
                'success',
                $actor
            );

            return ApiResponse::success([
                'public_id' => $user->public_id,
                'roles' => $user->getRoleNames()->values(),
            ]);
        }, 3);
    }

    private function authorizeSuperAdmin(
        Request $request,
        User $actor
    ): void {
        abort_unless(
            $actor->isActive()
            && $actor->email_verified_at !== null
            && $actor->hasRole('super_admin')
            && $this->sessions->isValid($request, $actor),
            403
        );
    }
}