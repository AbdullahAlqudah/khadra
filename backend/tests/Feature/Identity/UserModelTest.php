<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use DatabaseTransactions;

    private function createUser(
        array $attributes = []
    ): User {
        $user = new User();

        $user->forceFill(array_merge([
            'name' => 'KHADRA Test User',
            'email' => Str::uuid() . '@example.com',
            'password' => 'TestPassword123!',
            'status' => 'active',
        ], $attributes));

        $user->save();

        return $user;
    }

    /*
    |--------------------------------------------------------------------------
    | Model Persistence
    |--------------------------------------------------------------------------
    */

    public function test_user_can_be_created(): void
    {
        $user = $this->createUser();

        $this->assertNotNull($user->id);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => $user->email,
            'status' => 'active',
        ]);
    }

    public function test_user_can_be_retrieved(): void
    {
        $user = $this->createUser();

        $retrieved = User::findOrFail($user->id);

        $this->assertSame(
            $user->email,
            $retrieved->email
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Public Identifier
    |--------------------------------------------------------------------------
    */

    public function test_public_id_is_generated_automatically(): void
    {
        $user = $this->createUser();

        $this->assertNotNull($user->public_id);

        $this->assertTrue(
            Str::isUlid($user->public_id)
        );

        $this->assertSame(
            26,
            strlen($user->public_id)
        );
    }

    public function test_public_ids_are_unique(): void
    {
        $first = $this->createUser();

        $second = $this->createUser();

        $this->assertNotSame(
            $first->public_id,
            $second->public_id
        );
    }

    public function test_user_uses_public_id_as_route_key(): void
    {
        $user = $this->createUser();

        $this->assertSame(
            'public_id',
            $user->getRouteKeyName()
        );

        $this->assertSame(
            $user->public_id,
            $user->getRouteKey()
        );

        $this->assertSame(
            'id',
            $user->getKeyName()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Password Security
    |--------------------------------------------------------------------------
    */

    public function test_password_is_automatically_hashed(): void
    {
        $password = 'SecurePassword123!';

        $user = $this->createUser([
            'password' => $password,
        ]);

        $storedPassword = DB::table('users')
            ->where('id', $user->id)
            ->value('password');

        $this->assertNotSame(
            $password,
            $storedPassword
        );

        $this->assertTrue(
            Hash::check($password, $storedPassword)
        );
    }

    public function test_password_is_hidden_from_serialization(): void
    {
        $user = $this->createUser();

        $data = $user->toArray();

        $this->assertArrayNotHasKey(
            'password',
            $data
        );

        $this->assertArrayNotHasKey(
            'remember_token',
            $data
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Mass Assignment Protection
    |--------------------------------------------------------------------------
    */

    public function test_sensitive_attributes_are_not_fillable(): void
    {
        $user = new User();

        $this->assertFalse(
            $user->isFillable('id')
        );

        $this->assertFalse(
            $user->isFillable('public_id')
        );

        $this->assertFalse(
            $user->isFillable('status')
        );

        $this->assertFalse(
            $user->isFillable('email_verified_at')
        );

        $this->assertFalse(
            $user->isFillable('phone_verified_at')
        );

        $this->assertFalse(
            $user->isFillable('last_login_at')
        );
    }

    public function test_allowed_attributes_are_fillable(): void
    {
        $user = new User();

        foreach ([
            'name',
            'email',
            'phone',
            'password',
        ] as $attribute) {
            $this->assertTrue(
                $user->isFillable($attribute)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | User Status
    |--------------------------------------------------------------------------
    */

    public function test_active_user_is_recognized(): void
    {
        $user = $this->createUser([
            'status' => 'active',
        ]);

        $this->assertTrue(
            $user->isActive()
        );

        $this->assertFalse(
            $user->isPending()
        );
    }

    public function test_pending_user_is_recognized(): void
    {
        $user = $this->createUser([
            'status' => 'pending',
        ]);

        $this->assertTrue(
            $user->isPending()
        );

        $this->assertFalse(
            $user->isActive()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Soft Deletes
    |--------------------------------------------------------------------------
    */

    public function test_user_can_be_soft_deleted(): void
    {
        $user = $this->createUser();

        $user->delete();

        $this->assertSoftDeleted('users', [
            'id' => $user->id,
        ]);

        $this->assertNull(
            User::find($user->id)
        );

        $this->assertNotNull(
            User::withTrashed()->find($user->id)
        );
    }

    public function test_soft_deleted_user_can_be_restored(): void
    {
        $user = $this->createUser();

        $user->delete();

        $user->restore();

        $this->assertNotSoftDeleted('users', [
            'id' => $user->id,
        ]);

        $this->assertNotNull(
            User::find($user->id)
        );
    }
}