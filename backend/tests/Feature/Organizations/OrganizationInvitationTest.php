<?php

namespace Tests\Feature\Organizations;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\Support\CreatesBusinessTestData;
use Tests\TestCase;

class OrganizationInvitationTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesBusinessTestData;

    public function test_invitation_can_be_created(): void
    {
        $organization = $this->createTestOrganization();

        $inviter = $this->createTestUser();

        $invitation = $this->createTestInvitation(
            $organization,
            $inviter
        );

        $this->assertNotNull($invitation->id);

        $this->assertTrue(
            Str::isUlid($invitation->public_id)
        );

        $this->assertDatabaseHas(
            'organization_invitations',
            [
                'id' => $invitation->id,
                'status' => 'pending',
            ]
        );
    }

    public function test_invitation_relationships_work(): void
    {
        $organization = $this->createTestOrganization();

        $inviter = $this->createTestUser();

        $invitation = $this->createTestInvitation(
            $organization,
            $inviter
        );

        $this->assertTrue(
            $invitation->organization->is($organization)
        );

        $this->assertTrue(
            $invitation->invitedBy->is($inviter)
        );

        $this->assertTrue(
            $organization->invitations()
                ->get()
                ->contains($invitation)
        );

        $this->assertTrue(
            $inviter->sentOrganizationInvitations()
                ->get()
                ->contains($invitation)
        );
    }

    public function test_pending_invitation_is_valid(): void
    {
        $invitation = $this->createTestInvitation(
            $this->createTestOrganization(),
            $this->createTestUser()
        );

        $this->assertTrue($invitation->isPending());

        $this->assertFalse($invitation->isExpired());

        $this->assertTrue($invitation->isValid());
    }

    public function test_expired_invitation_is_invalid(): void
    {
        $invitation = $this->createTestInvitation(
            $this->createTestOrganization(),
            $this->createTestUser(),
            [
                'expires_at' => now()->subMinute(),
            ]
        );

        $this->assertTrue($invitation->isExpired());

        $this->assertFalse($invitation->isValid());
    }

    public function test_accepted_invitation_is_invalid(): void
    {
        $acceptedBy = $this->createTestUser();

        $invitation = $this->createTestInvitation(
            $this->createTestOrganization(),
            $this->createTestUser(),
            [
                'email' => $acceptedBy->email,
                'status' => 'accepted',
                'accepted_by_user_id' => $acceptedBy->id,
                'accepted_at' => now(),
            ]
        );

        $this->assertTrue($invitation->isAccepted());

        $this->assertFalse($invitation->isValid());

        $this->assertTrue(
            $invitation->acceptedBy->is($acceptedBy)
        );

        $this->assertTrue(
            $acceptedBy->acceptedOrganizationInvitations()
                ->get()
                ->contains($invitation)
        );
    }

    public function test_revoked_invitation_is_invalid(): void
    {
        $invitation = $this->createTestInvitation(
            $this->createTestOrganization(),
            $this->createTestUser(),
            [
                'status' => 'revoked',
                'revoked_at' => now(),
            ]
        );

        $this->assertTrue($invitation->isRevoked());

        $this->assertFalse($invitation->isValid());
    }

    public function test_token_hash_is_hidden(): void
    {
        $invitation = $this->createTestInvitation(
            $this->createTestOrganization(),
            $this->createTestUser()
        );

        $this->assertSame(
            64,
            strlen($invitation->token_hash)
        );

        $this->assertArrayNotHasKey(
            'token_hash',
            $invitation->toArray()
        );
    }

    public function test_duplicate_token_hash_is_rejected(): void
    {
        $organization = $this->createTestOrganization();

        $inviter = $this->createTestUser();

        $invitation = $this->createTestInvitation(
            $organization,
            $inviter
        );

        try {
            $this->createTestInvitation(
                $organization,
                $inviter,
                [
                    'token_hash' => $invitation->token_hash,
                ]
            );

            $this->fail(
                'Duplicate token hash was accepted.'
            );
        } catch (QueryException $exception) {
            $this->assertSame(
                1062,
                (int) $exception->errorInfo[1]
            );
        }
    }
}