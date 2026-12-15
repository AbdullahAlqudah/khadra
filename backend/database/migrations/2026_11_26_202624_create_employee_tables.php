<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('organization_member_id')
                ->unique()
                ->constrained('organization_members')
                ->restrictOnDelete();

            $table->string('employee_number', 50)->unique();

            $table->string('employment_type', 30);

            $table->date('hire_date');

            $table->date('probation_end_date')->nullable();

            $table->date('termination_date')->nullable();

            $table->string('status', 30)
                ->default('active')
                ->index();

            $table->text('termination_reason')->nullable();

            $table->timestamps();
        });

        Schema::create('employee_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->restrictOnDelete();

            $table->foreignId('position_id')
                ->constrained('positions')
                ->restrictOnDelete();

            $table->foreignId('branch_id')
                ->nullable()
                ->constrained('branches')
                ->restrictOnDelete();

            $table->foreignId('manager_employee_id')
                ->nullable()
                ->constrained('employees')
                ->restrictOnDelete();

            $table->date('starts_at');

            $table->date('ends_at')->nullable();

            $table->boolean('is_primary')->default(true);

            $table->string('status', 30)
                ->default('active')
                ->index();

            $table->timestamps();

            $table->index(['employee_id', 'status']);
        });

        Schema::create('employee_compensations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->restrictOnDelete();

            $table->foreignId('currency_id')
                ->constrained('currencies')
                ->restrictOnDelete();

            $table->string('compensation_type', 30);

            $table->decimal('base_amount', 19, 3);

            $table->string('payment_frequency', 30);

            $table->date('effective_from');

            $table->date('effective_until')->nullable();

            $table->foreignId('approved_by_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['employee_id', 'effective_from']);
        });

        Schema::create('employee_documents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->restrictOnDelete();

            $table->foreignId('media_file_id')
                ->constrained('media_files')
                ->restrictOnDelete();

            $table->string('document_type', 50)->index();

            $table->string('title', 255);

            $table->date('issued_at')->nullable();

            $table->date('expires_at')->nullable()->index();

            $table->string('status', 30)
                ->default('active');

            $table->timestamps();
        });

        Schema::create('employee_status_history', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->restrictOnDelete();

            $table->foreignId('changed_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('previous_status', 30)->nullable();

            $table->string('new_status', 30);

            $table->text('reason')->nullable();

            $table->dateTime('created_at')->useCurrent();

            $table->index(['employee_id', 'created_at']);
        });

        DB::statement("
            ALTER TABLE employees
            ADD CONSTRAINT chk_employee_termination_date
            CHECK (
                termination_date IS NULL
                OR termination_date >= hire_date
            )
        ");

        DB::statement("
            ALTER TABLE employees
            ADD CONSTRAINT chk_employee_probation_date
            CHECK (
                probation_end_date IS NULL
                OR probation_end_date >= hire_date
            )
        ");

        DB::statement("
            ALTER TABLE employee_assignments
            ADD CONSTRAINT chk_employee_assignment_dates
            CHECK (
                ends_at IS NULL
                OR ends_at >= starts_at
            )
        ");

        DB::statement("
            ALTER TABLE employee_assignments
            ADD CONSTRAINT chk_employee_assignment_manager
            CHECK (
                manager_employee_id IS NULL
                OR manager_employee_id <> employee_id
            )
        ");

        DB::statement("
            ALTER TABLE employee_compensations
            ADD CONSTRAINT chk_employee_compensation_amount
            CHECK (base_amount >= 0)
        ");

        DB::statement("
            ALTER TABLE employee_compensations
            ADD CONSTRAINT chk_employee_compensation_dates
            CHECK (
                effective_until IS NULL
                OR effective_until >= effective_from
            )
        ");

        DB::statement("
            ALTER TABLE employee_documents
            ADD CONSTRAINT chk_employee_document_dates
            CHECK (
                issued_at IS NULL
                OR expires_at IS NULL
                OR expires_at >= issued_at
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_status_history');
        Schema::dropIfExists('employee_documents');
        Schema::dropIfExists('employee_compensations');
        Schema::dropIfExists('employee_assignments');
        Schema::dropIfExists('employees');
    }
};