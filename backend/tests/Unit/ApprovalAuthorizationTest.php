<?php

namespace Tests\Unit;

use App\Models\User;
use App\Shared\Services\Approvals\ApprovalAuthorizationService;
use App\Shared\Services\Authorization\OrganizationRoleService;
use Mockery;
use Tests\TestCase;

class ApprovalAuthorizationTest extends TestCase
{
    private function actor(): User
    {
        $user = new User();

        $user->forceFill([
            'id' => 10,
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        return $user;
    }

    private function approval(array $overrides = []): object
    {
        return (object) array_merge([
            'requested_by_user_id' => 20,
            'organization_id' => 100,
        ], $overrides);
    }

    private function step(array $overrides = []): object
    {
        return (object) array_merge([
            'assigned_to_user_id' => null,
            'required_role_id' => 5,
            'required_permission_id' => null,
            'scope_type' => 'organization',
        ], $overrides);
    }

    public function test_self_approval_is_denied(): void
    {
        $roles = Mockery::mock(
            OrganizationRoleService::class
        );

        $service = new ApprovalAuthorizationService($roles);

        $this->assertFalse(
            $service->canDecide(
                $this->actor(),
                $this->approval([
                    'requested_by_user_id' => 10,
                ]),
                $this->step()
            )
        );
    }

    public function test_suspended_user_is_denied(): void
    {
        $roles = Mockery::mock(
            OrganizationRoleService::class
        );

        $actor = $this->actor();
        $actor->status = 'suspended';

        $service = new ApprovalAuthorizationService($roles);

        $this->assertFalse(
            $service->canDecide(
                $actor,
                $this->approval(),
                $this->step()
            )
        );
    }

    public function test_unverified_user_is_denied(): void
    {
        $roles = Mockery::mock(
            OrganizationRoleService::class
        );

        $actor = $this->actor();
        $actor->email_verified_at = null;

        $service = new ApprovalAuthorizationService($roles);

        $this->assertFalse(
            $service->canDecide(
                $actor,
                $this->approval(),
                $this->step()
            )
        );
    }

    public function test_request_assigned_to_another_user_is_denied(): void
    {
        $roles = Mockery::mock(
            OrganizationRoleService::class
        );

        $service = new ApprovalAuthorizationService($roles);

        $this->assertFalse(
            $service->canDecide(
                $this->actor(),
                $this->approval(),
                $this->step([
                    'assigned_to_user_id' => 30,
                ])
            )
        );
    }

    public function test_organization_scope_requires_organization(): void
    {
        $roles = Mockery::mock(
            OrganizationRoleService::class
        );

        $service = new ApprovalAuthorizationService($roles);

        $this->assertFalse(
            $service->canDecide(
                $this->actor(),
                $this->approval([
                    'organization_id' => null,
                ]),
                $this->step()
            )
        );
    }

    public function test_unknown_scope_is_denied(): void
    {
        $roles = Mockery::mock(
            OrganizationRoleService::class
        );

        $service = new ApprovalAuthorizationService($roles);

        $this->assertFalse(
            $service->canDecide(
                $this->actor(),
                $this->approval(),
                $this->step([
                    'scope_type' => 'unknown',
                ])
            )
        );
    }

    public function test_missing_role_and_permission_are_denied(): void
    {
        $roles = Mockery::mock(
            OrganizationRoleService::class
        );

        $service = new ApprovalAuthorizationService($roles);

        $this->assertFalse(
            $service->canDecide(
                $this->actor(),
                $this->approval(),
                $this->step([
                    'required_role_id' => null,
                    'required_permission_id' => null,
                ])
            )
        );
    }

    public function test_missing_scoped_permission_is_denied(): void
    {
        $actor = $this->actor();

        $roles = Mockery::mock(
            OrganizationRoleService::class
        );

        $roles->shouldReceive('hasPermission')
            ->once()
            ->with($actor, 100, 'approvals.view')
            ->andReturn(false);

        $service = new ApprovalAuthorizationService($roles);

        $this->assertFalse(
            $service->canDecide(
                $actor,
                $this->approval(),
                $this->step()
            )
        );
    }

    public function test_correct_scoped_role_can_approve(): void
    {
        $actor = $this->actor();

        $roles = Mockery::mock(
            OrganizationRoleService::class
        );

        $roles->shouldReceive('hasPermission')
            ->once()
            ->with($actor, 100, 'approvals.view')
            ->andReturn(true);

        $roles->shouldReceive('hasPermission')
            ->once()
            ->with($actor, 100, 'approvals.approve')
            ->andReturn(true);

        $roles->shouldReceive('hasRole')
            ->once()
            ->with($actor, 100, 5)
            ->andReturn(true);

        $service = new ApprovalAuthorizationService($roles);

        $this->assertTrue(
            $service->canDecide(
                $actor,
                $this->approval(),
                $this->step()
            )
        );
    }

    public function test_wrong_organization_permission_is_denied(): void
    {
        $actor = $this->actor();

        $roles = Mockery::mock(
            OrganizationRoleService::class
        );

        $roles->shouldReceive('hasPermission')
            ->once()
            ->with($actor, 200, 'approvals.view')
            ->andReturn(false);

        $service = new ApprovalAuthorizationService($roles);

        $this->assertFalse(
            $service->canDecide(
                $actor,
                $this->approval([
                    'organization_id' => 200,
                ]),
                $this->step()
            )
        );
    }
}