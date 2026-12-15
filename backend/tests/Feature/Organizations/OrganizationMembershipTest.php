<?php

namespace Tests\Feature\Organizations;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CreatesBusinessTestData;
use Tests\TestCase;

class OrganizationMembershipTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesBusinessTestData;

    public function test_membership_relationships_work(): void
    {
        $user = $this->createTestUser();

        $organization = $this->createTestOrganization();

        $membership = $this->createTestMembership(
            $organization,
            $user
        );

        $this->assertTrue(
            $membership->user->is($user)
        );

        $this->assertTrue(
            $membership->organization->is($organization)
        );

        $this->assertTrue(
            $user->organizationMemberships()
                ->get()
                ->contains($membership)
        );

        $this->assertTrue(
            $organization->members()
                ->get()
                ->contains($membership)
        );
    }

    public function test_user_can_join_multiple_organizations(): void
    {
        $user = $this->createTestUser();

        $first = $this->createTestOrganization();

        $second = $this->createTestOrganization();

        $this->createTestMembership($first, $user);

        $this->createTestMembership($second, $user);

        $this->assertSame(
            2,
            $user->organizations()->count()
        );

        $this->assertTrue(
            $user->organizations()->get()->contains($first)
        );

        $this->assertTrue(
            $user->organizations()->get()->contains($second)
        );
    }

    public function test_organization_can_have_multiple_users(): void
    {
        $organization = $this->createTestOrganization();

        $first = $this->createTestUser();

        $second = $this->createTestUser();

        $this->createTestMembership($organization, $first);

        $this->createTestMembership($organization, $second);

        $this->assertSame(
            2,
            $organization->users()->count()
        );
    }

    public function test_only_active_organizations_are_returned(): void
    {
        $user = $this->createTestUser();

        $active = $this->createTestOrganization();

        $invited = $this->createTestOrganization();

        $former = $this->createTestOrganization();

        $this->createTestMembership($active, $user);

        $this->createTestMembership($invited, $user, [
            'status' => 'invited',
            'joined_at' => null,
        ]);

        $this->createTestMembership($former, $user, [
            'joined_at' => now()->subDays(5),
            'left_at' => now(),
        ]);

        $organizations = $user->activeOrganizations()->get();

        $this->assertCount(1, $organizations);

        $this->assertTrue(
            $organizations->first()->is($active)
        );
    }

    public function test_only_active_members_are_returned(): void
    {
        $organization = $this->createTestOrganization();

        $active = $this->createTestUser();

        $invited = $this->createTestUser();

        $this->createTestMembership($organization, $active);

        $this->createTestMembership(
            $organization,
            $invited,
            [
                'status' => 'invited',
                'joined_at' => null,
            ]
        );

        $users = $organization->activeUsers()->get();

        $this->assertCount(1, $users);

        $this->assertTrue(
            $users->first()->is($active)
        );
    }

    public function test_duplicate_membership_is_rejected(): void
    {
        $organization = $this->createTestOrganization();

        $user = $this->createTestUser();

        $this->createTestMembership($organization, $user);

        try {
            $this->createTestMembership(
                $organization,
                $user
            );

            $this->fail(
                'Duplicate membership was accepted.'
            );
        } catch (QueryException $exception) {
            $this->assertSame(
                1062,
                (int) $exception->errorInfo[1]
            );
        }
    }

    public function test_membership_can_identify_inviter(): void
    {
        $organization = $this->createTestOrganization();

        $user = $this->createTestUser();

        $inviter = $this->createTestUser();

        $membership = $this->createTestMembership(
            $organization,
            $user,
            [
                'invited_by_user_id' => $inviter->id,
            ]
        );

        $this->assertTrue(
            $membership->invitedBy->is($inviter)
        );

        $this->assertTrue(
            $inviter->invitedOrganizationMembers()
                ->get()
                ->contains($membership)
        );
    }

    public function test_membership_status_helpers_work(): void
    {
        $organization = $this->createTestOrganization();

        $user = $this->createTestUser();

        $membership = $this->createTestMembership(
            $organization,
            $user
        );

        $this->assertTrue($membership->isActive());

        $this->assertFalse($membership->isInvited());

        $this->assertFalse($membership->hasLeft());

        $membership->forceFill([
            'left_at' => now(),
        ])->save();

        $this->assertTrue($membership->hasLeft());

        $this->assertFalse($membership->isActive());
    }
}
