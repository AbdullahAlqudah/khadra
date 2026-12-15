<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();

            $table->string('code', 100)->unique();

            $table->string('module', 100)->index();

            $table->string('name_ar', 150);
            $table->string('name_en', 150);

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });

        Schema::create('approval_workflow_versions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('approval_workflow_id')
                ->constrained('approval_workflows')
                ->restrictOnDelete();

            $table->unsignedInteger('version');

            $table->string('status', 30)
                ->default('draft');

            $table->json('conditions')->nullable();

            $table->boolean('allow_self_approval')
                ->default(false);

            $table->foreignId('published_by_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('published_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['approval_workflow_id', 'version'],
                'approval_workflow_version_unique'
            );
        });

        Schema::create('approval_workflow_steps', function (Blueprint $table) {
            $table->id();

            $table->foreignId('approval_workflow_version_id')
                ->constrained('approval_workflow_versions')
                ->restrictOnDelete();

            $table->unsignedSmallInteger('step_order');

            $table->string('name_ar', 150);
            $table->string('name_en', 150);

            $table->foreignId('required_role_id')
                ->nullable()
                ->constrained('roles')
                ->restrictOnDelete();

            $table->foreignId('required_permission_id')
                ->nullable()
                ->constrained('permissions')
                ->restrictOnDelete();

            $table->string('scope_type', 30)
                ->default('organization');

            $table->unsignedSmallInteger('required_approvals')
                ->default(1);

            $table->unsignedInteger('timeout_hours')
                ->nullable();

            $table->json('conditions')->nullable();

            $table->timestamps();

            $table->unique(
                ['approval_workflow_version_id', 'step_order'],
                'approval_workflow_step_unique'
            );
        });

        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->string('request_number', 50)->unique();

            $table->foreignId('approval_workflow_version_id')
                ->constrained('approval_workflow_versions')
                ->restrictOnDelete();

            $table->foreignId('requested_by_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('organization_id')
                ->nullable()
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->string('subject_type', 100);

            $table->unsignedBigInteger('subject_id');

            $table->string('status', 30)
                ->default('pending')
                ->index();

            $table->decimal('amount', 19, 3)->nullable();

            $table->foreignId('currency_id')
                ->nullable()
                ->constrained('currencies')
                ->restrictOnDelete();

            $table->json('subject_snapshot')->nullable();

            $table->text('reason')->nullable();

            $table->dateTime('submitted_at')->nullable();

            $table->dateTime('resolved_at')->nullable();

            $table->dateTime('expires_at')->nullable();

            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('approval_request_steps', function (Blueprint $table) {
            $table->id();

            $table->foreignId('approval_request_id')
                ->constrained('approval_requests')
                ->restrictOnDelete();

            $table->foreignId('approval_workflow_step_id')
                ->constrained('approval_workflow_steps')
                ->restrictOnDelete();

            $table->unsignedSmallInteger('step_order');

            $table->string('status', 30)
                ->default('waiting')
                ->index();

            $table->unsignedSmallInteger('required_approvals')
                ->default(1);

            $table->foreignId('assigned_to_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('started_at')->nullable();

            $table->dateTime('completed_at')->nullable();

            $table->dateTime('due_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['approval_request_id', 'step_order'],
                'approval_request_step_unique'
            );
        });

        Schema::create('approval_decisions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('approval_request_step_id')
                ->constrained('approval_request_steps')
                ->restrictOnDelete();

            $table->foreignId('decided_by_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('decision', 30);

            $table->text('notes')->nullable();

            $table->dateTime('decided_at')->useCurrent();

            $table->unique(
                ['approval_request_step_id', 'decided_by_user_id'],
                'approval_decision_user_unique'
            );
        });

        DB::statement("
            ALTER TABLE approval_workflow_steps
            ADD CONSTRAINT chk_workflow_required_approvals
            CHECK (required_approvals > 0)
        ");

        DB::statement("
            ALTER TABLE approval_request_steps
            ADD CONSTRAINT chk_request_required_approvals
            CHECK (required_approvals > 0)
        ");

        DB::statement("
            ALTER TABLE approval_requests
            ADD CONSTRAINT chk_approval_amount_currency
            CHECK (
                (amount IS NULL AND currency_id IS NULL)
                OR
                (
                    amount IS NOT NULL
                    AND amount >= 0
                    AND currency_id IS NOT NULL
                )
            )
        ");

        DB::statement("
            ALTER TABLE approval_decisions
            ADD CONSTRAINT chk_approval_decision
            CHECK (
                decision IN (
                    'approved',
                    'rejected',
                    'changes_requested'
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_decisions');
        Schema::dropIfExists('approval_request_steps');
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('approval_workflow_steps');
        Schema::dropIfExists('approval_workflow_versions');
        Schema::dropIfExists('approval_workflows');
    }
};