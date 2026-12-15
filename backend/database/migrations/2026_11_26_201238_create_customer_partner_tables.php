<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->string('customer_number', 30)->unique();

            $table->string('customer_type', 30)->index();

            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('organization_id')
                ->nullable()
                ->unique()
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->string('status', 30)
                ->default('active')
                ->index();

            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE customers
            ADD CONSTRAINT chk_customer_ownership
            CHECK (
                (
                    customer_type = 'individual'
                    AND user_id IS NOT NULL
                    AND organization_id IS NULL
                )
                OR
                (
                    customer_type = 'organization'
                    AND user_id IS NULL
                    AND organization_id IS NOT NULL
                )
            )
        ");

        Schema::create('partners', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->string('partner_number', 30)->unique();

            $table->string('partner_type', 30)->index();

            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('organization_id')
                ->nullable()
                ->unique()
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->string('status', 30)
                ->default('pending')
                ->index();

            $table->string('verification_status', 30)
                ->default('unverified')
                ->index();

            $table->dateTime('verified_at')->nullable();

            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE partners
            ADD CONSTRAINT chk_partner_ownership
            CHECK (
                (
                    partner_type = 'individual'
                    AND user_id IS NOT NULL
                    AND organization_id IS NULL
                )
                OR
                (
                    partner_type = 'organization'
                    AND user_id IS NULL
                    AND organization_id IS NOT NULL
                )
            )
        ");

        Schema::create('partner_status_history', function (Blueprint $table) {
            $table->id();

            $table->foreignId('partner_id')
                ->constrained('partners')
                ->restrictOnDelete();

            $table->foreignId('changed_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30);

            $table->text('reason')->nullable();

            $table->dateTime('created_at')->useCurrent();

            $table->index(['partner_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_status_history');
        Schema::dropIfExists('partners');
        Schema::dropIfExists('customers');
    }
};