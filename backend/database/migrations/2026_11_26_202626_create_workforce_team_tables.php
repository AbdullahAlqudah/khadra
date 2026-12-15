<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('department_id')
                ->constrained('departments')
                ->restrictOnDelete();

            $table->foreignId('branch_id')
                ->nullable()
                ->constrained('branches')
                ->restrictOnDelete();

            $table->string('code', 50);

            $table->string('name_ar', 150);
            $table->string('name_en', 150);

            $table->string('team_type', 30);

            $table->text('description')->nullable();

            $table->string('status', 30)
                ->default('active')
                ->index();

            $table->timestamps();

            $table->unique(['department_id', 'code']);
        });

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();

            $table->foreignId('team_id')
                ->constrained('teams')
                ->restrictOnDelete();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->restrictOnDelete();

            $table->string('team_role', 30)
                ->default('member');

            $table->date('joined_at');

            $table->date('left_at')->nullable();

            $table->string('status', 30)
                ->default('active')
                ->index();

            $table->timestamps();

            $table->unique(
                ['team_id', 'employee_id', 'joined_at'],
                'team_membership_unique'
            );
        });

        DB::statement("
            ALTER TABLE team_members
            ADD CONSTRAINT chk_team_membership_dates
            CHECK (
                left_at IS NULL
                OR left_at >= joined_at
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('teams');
    }
};