<?php

namespace Tests\Feature\Database;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    private function createUser(
        array $attributes = []
    ): User {
        $user = new User();

        $user->forceFill(array_merge([
            'name' => 'Database Test User',
            'email' => Str::uuid() . '@example.com',
            'password' => 'TestPassword123!',
            'status' => 'active',
        ], $attributes));

        $user->save();

        return $user;
    }

    /*
    |--------------------------------------------------------------------------
    | Testing Environment
    |--------------------------------------------------------------------------
    */

    public function test_correct_database_is_connected(): void
    {
        $result = DB::selectOne(
            'SELECT DATABASE() AS database_name'
        );

        $this->assertSame(
            'khadra_testing_wamp_20261216_141205',
            $result->database_name
        );
    }

    public function test_foreign_key_checks_are_enabled(): void
    {
        $result = DB::selectOne(
            'SELECT @@SESSION.foreign_key_checks AS enabled'
        );

        $this->assertSame(
            1,
            (int) $result->enabled
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Unique Constraints
    |--------------------------------------------------------------------------
    */

    public function test_duplicate_user_email_is_rejected(): void
    {
        $user = $this->createUser();

        try {
            $this->createUser([
                'email' => $user->email,
            ]);

            $this->fail(
                'Duplicate email was accepted.'
            );
        } catch (QueryException $exception) {
            $this->assertSame(
                1062,
                (int) $exception->errorInfo[1]
            );
        }
    }

    public function test_duplicate_public_id_is_rejected(): void
    {
        $user = $this->createUser();

        try {
            $this->createUser([
                'public_id' => $user->public_id,
            ]);

            $this->fail(
                'Duplicate public ID was accepted.'
            );
        } catch (QueryException $exception) {
            $this->assertSame(
                1062,
                (int) $exception->errorInfo[1]
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Foreign Key Constraints
    |--------------------------------------------------------------------------
    */

    public function test_invalid_foreign_key_is_rejected(): void
    {
        $user = $this->createUser();

        $invalidMediaId = (int) DB::table('media_files')
            ->max('id') + 1;

        try {
            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'avatar_media_id' => $invalidMediaId,
                ]);

            $this->fail(
                'Invalid foreign key was accepted.'
            );
        } catch (QueryException $exception) {
            $this->assertSame(
                1452,
                (int) $exception->errorInfo[1]
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Check Constraints
    |--------------------------------------------------------------------------
    */

    public function test_invalid_sequence_padding_is_rejected(): void
    {
        try {
            DB::table('document_sequences')->insert([
                'sequence_key' => 'test-' . Str::uuid(),
                'document_type' => 'invoice',
                'organization_id' => null,
                'period_key' => 'global',
                'prefix' => 'INV-',
                'last_number' => 0,
                'padding' => 21,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->fail(
                'Invalid sequence padding was accepted.'
            );
        } catch (QueryException $exception) {
            $this->assertContains(
                (int) $exception->errorInfo[1],
                [4025, 3819]
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Transaction Integrity
    |--------------------------------------------------------------------------
    */

    public function test_transaction_can_be_rolled_back(): void
    {
        $email = Str::uuid() . '@example.com';

        DB::beginTransaction();

        try {
            $this->createUser([
                'email' => $email,
            ]);

            $this->assertDatabaseHas('users', [
                'email' => $email,
            ]);
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseMissing('users', [
            'email' => $email,
        ]);
    }
}