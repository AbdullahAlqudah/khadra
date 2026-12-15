<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->string('branch_code', 50)->unique();

            $table->foreignId('organization_id')
                ->nullable()
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->foreignId('partner_id')
                ->nullable()
                ->constrained('partners')
                ->restrictOnDelete();

            $table->foreignId('address_id')
                ->nullable()
                ->constrained('addresses')
                ->restrictOnDelete();

            $table->string('name_ar', 150);
            $table->string('name_en', 150)->nullable();

            $table->string('branch_type', 30)
                ->default('office');

            $table->string('phone', 30)->nullable();
            $table->string('email', 255)->nullable();

            $table->boolean('is_headquarters')->default(false);

            $table->string('status', 30)
                ->default('active')
                ->index();

            $table->dateTime('opened_at')->nullable();
            $table->dateTime('closed_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement("
            ALTER TABLE branches
            ADD CONSTRAINT chk_branch_ownership
            CHECK (
                (
                    organization_id IS NOT NULL
                    AND partner_id IS NULL
                )
                OR
                (
                    organization_id IS NULL
                    AND partner_id IS NOT NULL
                )
            )
        ");

        DB::statement("
            ALTER TABLE branches
            ADD CONSTRAINT chk_branch_dates
            CHECK (
                closed_at IS NULL
                OR opened_at IS NULL
                OR closed_at >= opened_at
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};