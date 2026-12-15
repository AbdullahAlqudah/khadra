<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gardens', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('environment', 30);
            $table->string('country_code', 2)->nullable();
            $table->string('region', 150)->nullable();
            $table->decimal('area_m2', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('garden_plants', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('garden_id')->constrained()->restrictOnDelete();

            $table->foreignId('plant_species_id')
                ->nullable()
                ->constrained('plant_species')
                ->restrictOnDelete();

            $table->string('name', 150);
            $table->unsignedInteger('quantity')->default(1);
            $table->date('planted_on')->nullable();
            $table->string('growth_stage', 30)->nullable();
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['garden_id', 'status']);
        });

        Schema::create('plant_care_tasks', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('garden_plant_id')
                ->constrained('garden_plants')
                ->restrictOnDelete();

            $table->string('task_type', 30);
            $table->string('title', 150);
            $table->date('due_on');
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('repeat_every_days')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['garden_plant_id', 'status', 'due_on']);
        });

        Schema::create('plant_growth_logs', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('garden_plant_id')
                ->constrained('garden_plants')
                ->restrictOnDelete();

            $table->date('observed_on');
            $table->decimal('height_cm', 10, 2)->nullable();
            $table->unsignedInteger('leaf_count')->nullable();
            $table->string('growth_stage', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['garden_plant_id', 'observed_on']);
        });

        Schema::create('plant_health_logs', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('garden_plant_id')
                ->constrained('garden_plants')
                ->restrictOnDelete();

            $table->foreignId('plant_health_condition_id')
                ->nullable()
                ->constrained('plant_health_conditions')
                ->restrictOnDelete();

            $table->date('observed_on');
            $table->text('symptoms');
            $table->string('severity', 20);
            $table->string('status', 20)->default('open');
            $table->text('actions_taken')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['garden_plant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plant_health_logs');
        Schema::dropIfExists('plant_growth_logs');
        Schema::dropIfExists('plant_care_tasks');
        Schema::dropIfExists('garden_plants');
        Schema::dropIfExists('gardens');
    }
};