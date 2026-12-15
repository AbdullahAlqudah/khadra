<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authorization_scopes', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('role_id')
                ->constrained('roles')
                ->restrictOnDelete();

            $table->string('scope_type', 30);

            $table->string('resource_type', 50)
                ->default('none');

            $table->unsignedBigInteger('resource_id')
                ->default(0);

            $table->foreignId('granted_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('starts_at')->nullable();
            $table->dateTime('expires_at')->nullable();

            $table->dateTime('revoked_at')->nullable();

            $table->foreignId('revoked_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('revocation_reason')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                [
                    'user_id',
                    'role_id',
                    'scope_type',
                    'resource_type',
                    'resource_id'
                ],
                'authorization_scope_unique'
            );

            $table->index(
                ['resource_type', 'resource_id'],
                'authorization_scope_resource_index'
            );

            $table->index(
                ['user_id', 'is_active'],
                'authorization_scope_user_index'
            );
        });

        DB::statement("
            ALTER TABLE authorization_scopes
            ADD CONSTRAINT chk_authorization_scope_resource
            CHECK (
                (resource_type = 'none' AND resource_id = 0)
                OR
                (resource_type <> 'none' AND resource_id > 0)
            )
        ");

        DB::statement("
            ALTER TABLE authorization_scopes
            ADD CONSTRAINT chk_authorization_scope_dates
            CHECK (
                starts_at IS NULL
                OR expires_at IS NULL
                OR expires_at > starts_at
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('authorization_scopes');
    }
};
