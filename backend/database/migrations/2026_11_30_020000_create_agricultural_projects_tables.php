<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agricultural_projects', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('reference', 80);
            $table->string('name_ar', 200);
            $table->string('name_en', 200);
            $table->text('description')->nullable();
            $table->string('project_type', 50);
            $table->string('status', 30)->default('draft');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->decimal('budget', 18, 3)->default(0);
            $table->char('currency_code', 3);
            $table->timestamps();
            $table->unique(['organization_id', 'reference'], 'ap_org_ref_unique');
        });

        Schema::create('project_phases', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('project_id')->constrained('agricultural_projects')->restrictOnDelete();
            $table->string('name', 200);
            $table->unsignedInteger('sort_order')->default(0);
            $table->date('due_on')->nullable();
            $table->timestamps();
        });

        Schema::create('project_tasks', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('project_phase_id')->constrained()->restrictOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('priority', 20)->default('normal');
            $table->string('status', 30)->default('pending');
            $table->date('due_on')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('project_team_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('agricultural_projects')->restrictOnDelete();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['project_id', 'team_id']);
        });

        Schema::create('project_task_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_task_id')->constrained()->restrictOnDelete();
            $table->foreignId('team_member_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['project_task_id', 'team_member_id'], 'pta_task_member_unique');
        });

        Schema::create('project_materials', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('project_id')->constrained('agricultural_projects')->restrictOnDelete();
            $table->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('required_milli');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'inventory_item_id']);
        });

        Schema::create('project_expenses', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('project_id')->constrained('agricultural_projects')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('category', 50);
            $table->decimal('amount', 18, 3);
            $table->date('expense_date');
            $table->text('description');
            $table->string('request_key', 80);
            $table->timestamps();
            $table->unique(['project_id', 'request_key']);
        });

        Schema::create('project_progress_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('agricultural_projects')->restrictOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('event_type', 50);
            $table->text('description');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'project_progress_logs',
            'project_expenses',
            'project_materials',
            'project_task_assignments',
            'project_team_assignments',
            'project_tasks',
            'project_phases',
            'agricultural_projects',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};