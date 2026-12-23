<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('garden_care_plans', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('garden_id')->constrained('gardens')->restrictOnDelete();
            $table->foreignId('garden_plant_id')->unique()->constrained('garden_plants')->restrictOnDelete();
            $table->foreignId('plant_species_id')->constrained('plant_species')->restrictOnDelete();
            $table->foreignId('growing_advisor_session_id')->nullable()->constrained('growing_advisor_sessions')->restrictOnDelete();
            $table->string('source', 25);
            $table->string('request_key', 80);
            $table->char('request_hash', 64);
            $table->date('start_on');
            $table->string('language', 5);
            $table->json('evidence');
            $table->timestamps();
            $table->unique(['garden_id', 'request_key'], 'garden_plan_request_unique');
        });

        Schema::create('garden_care_plan_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('garden_care_plan_id')->constrained('garden_care_plans')->restrictOnDelete();
            $table->foreignId('plant_care_task_id')->unique()->constrained('plant_care_tasks')->restrictOnDelete();
            $table->string('step_key', 40);
            $table->unique(['garden_care_plan_id', 'step_key'], 'garden_plan_step_unique');
        });

        Schema::create('garden_ai_health_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_plant_diagnosis_id')->unique()->constrained('ai_plant_diagnoses')->restrictOnDelete();
            $table->foreignId('plant_health_log_id')->unique()->constrained('plant_health_logs')->restrictOnDelete();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('garden_ai_health_links');
        Schema::dropIfExists('garden_care_plan_tasks');
        Schema::dropIfExists('garden_care_plans');
    }
};
