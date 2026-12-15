<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    public function __construct(
        private readonly SessionSecurityService $sessions,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function index(array $filters)
    {
        return User::query()
            ->with('roles:id,name')
            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('public_id', $search);
                    });
                }
            )
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) =>
                    $query->where('status', $status)
            )
            ->when(
                $filters['role'] ?? null,
                fn ($query, $role) =>
                    $query->whereHas(
                        'roles',
                        fn ($roles) => $roles->where('name', $role)
                    )
            )
            ->orderByDesc('id')
            ->paginate(20)
            ->through(fn (User $user) => $this->resource($user));
    }

    public function show(string $publicId): array
    {
        $user = User::query()
            ->where('public_id', $publicId)
            ->firstOrFail();

        return $this->resource($user);
    }

    public function updateStatus(
        Request $request,
        User $actor,
        string $publicId,
        string $status
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $publicId,
            $status
        ) {
            $actor = User::query()
                ->whereKey($actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $actor->isActive()
                && $actor->email_verified_at
                && $actor->can('users.update')
                && $this->sessions->isValid($request, $actor),
                403
            );

            $user = User::query()
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($actor->id === $user->id, 403);

            abort_if($user->hasRole('super_admin'), 403);

            abort_if(
                $user->hasRole('admin')
                && !$actor->hasRole('super_admin'),
                403
            );

            if (!in_array($user->status, [
                'active',
                'pending',
                'suspended',
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This account cannot be updated.',
                ]);
            }

            if ($status === 'active' && !$user->email_verified_at) {
                throw ValidationException::withMessages([
                    'status' => 'Email verification is required.',
                ]);
            }

            if ($user->status === $status) {
                return $this->resource($user);
            }

            $user->forceFill([
                'status' => $status,
            ])->save();

            $this->sessions->incrementVersion($user);

            $user->tokens()->delete();

            $this->securityEvents->record(
                $request,
                'admin.user.status_changed',
                'high',
                'success',
                $actor
            );

            return $this->resource($user);
        }, 3);
    }

    public function resource(User $user): array
    {
        return [
            'public_id' => $user->public_id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'status' => $user->status,
            'email_verified' => $user->email_verified_at !== null,
            'roles' => $user->getRoleNames()->values()->all(),
            'last_login_at' => $user->last_login_at,
            'created_at' => $user->created_at,
        ];
    }
}