<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->string('code', 50);

            $table->string('name_ar', 100);
            $table->string('name_en', 100);

            $table->time('start_time');
            $table->time('end_time');

            $table->string('timezone', 100)
                ->default('Asia/Amman');

            $table->unsignedSmallInteger('break_minutes')
                ->default(0);

            $table->unsignedSmallInteger('grace_period_minutes')
                ->default(0);

            $table->boolean('crosses_midnight')
                ->default(false);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(['organization_id', 'code']);
        });

        Schema::create('employee_schedules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->restrictOnDelete();

            $table->foreignId('shift_id')
                ->nullable()
                ->constrained('shifts')
                ->restrictOnDelete();

            $table->foreignId('branch_id')
                ->nullable()
                ->constrained('branches')
                ->restrictOnDelete();

            $table->date('work_date');

            $table->dateTime('scheduled_start_at')->nullable();

            $table->dateTime('scheduled_end_at')->nullable();

            $table->unsignedSmallInteger('break_minutes')
                ->default(0);

            $table->string('schedule_type', 30)
                ->default('working_day');

            $table->string('status', 30)
                ->default('scheduled')
                ->index();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['employee_id', 'work_date']);
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->restrictOnDelete();

            $table->foreignId('employee_schedule_id')
                ->nullable()
                ->constrained('employee_schedules')
                ->restrictOnDelete();

            $table->date('work_date');

            $table->dateTime('check_in_at')->nullable();

            $table->dateTime('check_out_at')->nullable();

            $table->decimal('check_in_latitude', 10, 7)
                ->nullable();

            $table->decimal('check_in_longitude', 10, 7)
                ->nullable();

            $table->decimal('check_out_latitude', 10, 7)
                ->nullable();

            $table->decimal('check_out_longitude', 10, 7)
                ->nullable();

            $table->unsignedInteger('break_minutes')
                ->default(0);

            $table->unsignedInteger('worked_minutes')
                ->default(0);

            $table->unsignedInteger('overtime_minutes')
                ->default(0);

            $table->unsignedInteger('late_minutes')
                ->default(0);

            $table->string('status', 30)
                ->default('pending')
                ->index();

            $table->string('source', 30)
                ->default('manual');

            $table->foreignId('approved_by_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('approved_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['employee_id', 'work_date']);
        });

        Schema::create('work_logs', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->restrictOnDelete();

            $table->foreignId('team_id')
                ->nullable()
                ->constrained('teams')
                ->restrictOnDelete();

            $table->foreignId('attendance_record_id')
                ->nullable()
                ->constrained('attendance_records')
                ->restrictOnDelete();

            $table->string('work_type', 50)->index();

            $table->string('reference_type', 100)->nullable();

            $table->unsignedBigInteger('reference_id')
                ->nullable();

            $table->dateTime('started_at');

            $table->dateTime('ended_at')->nullable();

            $table->unsignedInteger('break_minutes')
                ->default(0);

            $table->unsignedInteger('worked_minutes')
                ->default(0);

            $table->text('description')->nullable();

            $table->string('status', 30)
                ->default('draft')
                ->index();

            $table->foreignId('approved_by_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('approved_at')->nullable();

            $table->timestamps();

            $table->index(['reference_type', 'reference_id']);

            $table->index(['employee_id', 'started_at']);
        });

        DB::statement("
            ALTER TABLE employee_schedules
            ADD CONSTRAINT chk_employee_schedule_dates
            CHECK (
                (
                    scheduled_start_at IS NULL
                    AND scheduled_end_at IS NULL
                )
                OR
                (
                    scheduled_start_at IS NOT NULL
                    AND scheduled_end_at IS NOT NULL
                    AND scheduled_end_at > scheduled_start_at
                )
            )
        ");

        DB::statement("
            ALTER TABLE attendance_records
            ADD CONSTRAINT chk_attendance_dates
            CHECK (
                check_out_at IS NULL
                OR (
                    check_in_at IS NOT NULL
                    AND check_out_at >= check_in_at
                )
            )
        ");

        DB::statement("
            ALTER TABLE work_logs
            ADD CONSTRAINT chk_work_log_dates
            CHECK (
                ended_at IS NULL
                OR ended_at >= started_at
            )
        ");

        DB::statement("
            ALTER TABLE work_logs
            ADD CONSTRAINT chk_work_log_reference
            CHECK (
                (
                    reference_type IS NULL
                    AND reference_id IS NULL
                )
                OR
                (
                    reference_type IS NOT NULL
                    AND reference_id IS NOT NULL
                    AND reference_id > 0
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('work_logs');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('employee_schedules');
        Schema::dropIfExists('shifts');
    }
};
