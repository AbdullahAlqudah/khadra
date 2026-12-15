<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->string('legal_name', 255);
            $table->string('commercial_name', 255)->nullable();

            $table->string('registration_number', 100)->nullable();
            $table->string('tax_number', 100)->nullable();

            $table->string('legal_structure', 50)->nullable();

            $table->foreignId('country_id')
                ->constrained('countries')
                ->restrictOnDelete();

            $table->string('business_email', 255)->nullable();
            $table->string('business_phone', 30)->nullable();

            $table->string('organization_kind', 30)->index();

            $table->string('status', 30)
                ->default('pending')
                ->index();

            $table->string('verification_status', 30)
                ->default('unverified')
                ->index();

            $table->timestamps();
            $table->softDeletes();

            $table->unique([
                'country_id',
                'registration_number'
            ]);
        });

        Schema::create('organization_members', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('invited_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('status', 30)
                ->default('invited')
                ->index();

            $table->dateTime('joined_at')->nullable();
            $table->dateTime('left_at')->nullable();

            $table->timestamps();

            $table->unique([
                'organization_id',
                'user_id'
            ]);
        });

        Schema::create('organization_invitations', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->foreignId('invited_by_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('accepted_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('email', 255)->index();

            $table->string('token_hash', 64)->unique();

            $table->string('status', 30)
                ->default('pending')
                ->index();

            $table->dateTime('expires_at')->index();
            $table->dateTime('accepted_at')->nullable();
            $table->dateTime('revoked_at')->nullable();

            $table->timestamps();

            $table->index([
                'organization_id',
                'email',
                'status'
            ], 'organization_invitation_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_invitations');
        Schema::dropIfExists('organization_members');
        Schema::dropIfExists('organizations');
    }
};