<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plant_families', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('scientific_name', 150)->unique();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('plant_species', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('plant_family_id')
                ->constrained('plant_families')
                ->restrictOnDelete();

            $table->string('scientific_name', 200)->unique();
            $table->string('slug', 150)->unique();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);

            $table->string('plant_type', 40);
            $table->string('life_cycle', 30)->nullable();

            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();

            $table->string('publication_status', 20)->default('draft');

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['plant_type', 'publication_status']);
        });

        Schema::create('plant_varieties', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('plant_species_id')
                ->constrained('plant_species')
                ->restrictOnDelete();

            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('cultivar_name', 150);

            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();

            $table->unsignedSmallInteger('maturity_days')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(
                ['plant_species_id', 'cultivar_name'],
                'plant_variety_species_cultivar_unique'
            );
        });

        Schema::create('soil_types', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 50)->unique();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('climate_zones', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 50)->unique();
            $table->string('classification_system', 50)->nullable();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('plant_growing_profiles', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('plant_species_id')
                ->constrained('plant_species')
                ->restrictOnDelete();

            $table->foreignId('plant_variety_id')
                ->nullable()
                ->constrained('plant_varieties')
                ->restrictOnDelete();

            $table->foreignId('soil_type_id')
                ->nullable()
                ->constrained('soil_types')
                ->restrictOnDelete();

            $table->foreignId('climate_zone_id')
                ->nullable()
                ->constrained('climate_zones')
                ->restrictOnDelete();

            $table->string('growing_environment', 30)
                ->default('outdoor');

            $table->decimal('temperature_min_c', 5, 2)->nullable();
            $table->decimal('temperature_max_c', 5, 2)->nullable();
            $table->decimal('temperature_optimal_c', 5, 2)->nullable();

            $table->decimal('soil_ph_min', 4, 2)->nullable();
            $table->decimal('soil_ph_max', 4, 2)->nullable();

            $table->decimal('humidity_min_percent', 5, 2)->nullable();
            $table->decimal('humidity_max_percent', 5, 2)->nullable();

            $table->decimal('sunlight_hours_min', 4, 2)->nullable();
            $table->decimal('sunlight_hours_max', 4, 2)->nullable();

            $table->unsignedInteger('plant_spacing_cm')->nullable();
            $table->unsignedInteger('row_spacing_cm')->nullable();

            $table->boolean('requires_good_drainage')->nullable();
            $table->boolean('frost_tolerant')->nullable();

            $table->text('notes_ar')->nullable();
            $table->text('notes_en')->nullable();

            $table->string('publication_status', 20)->default('draft');
            $table->timestamps();
        });

        Schema::create('plant_growing_seasons', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('plant_species_id')
                ->constrained('plant_species')
                ->restrictOnDelete();

            $table->foreignId('climate_zone_id')
                ->nullable()
                ->constrained('climate_zones')
                ->restrictOnDelete();

            $table->char('country_code', 2)->nullable();
            $table->string('region', 150)->nullable();

            $table->string('growing_environment', 30)
                ->default('outdoor');

            $table->unsignedTinyInteger('planting_start_month');
            $table->unsignedTinyInteger('planting_end_month');

            $table->unsignedTinyInteger('harvest_start_month')->nullable();
            $table->unsignedTinyInteger('harvest_end_month')->nullable();

            $table->text('notes_ar')->nullable();
            $table->text('notes_en')->nullable();

            $table->string('publication_status', 20)->default('draft');
            $table->timestamps();
        });

        Schema::create('plant_irrigation_profiles', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('plant_species_id')
                ->constrained('plant_species')
                ->restrictOnDelete();

            $table->foreignId('plant_growing_profile_id')
                ->nullable()
                ->constrained('plant_growing_profiles')
                ->restrictOnDelete();

            $table->string('growth_stage', 50);
            $table->string('irrigation_method', 50)->nullable();

            $table->decimal('crop_coefficient', 5, 3)->nullable();

            $table->decimal('water_min_mm_per_day', 8, 3)->nullable();
            $table->decimal('water_max_mm_per_day', 8, 3)->nullable();

            $table->text('instructions_ar')->nullable();
            $table->text('instructions_en')->nullable();

            $table->string('publication_status', 20)->default('draft');
            $table->timestamps();
        });

        Schema::create('plant_nutrition_profiles', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('plant_species_id')
                ->constrained('plant_species')
                ->restrictOnDelete();

            $table->foreignId('plant_growing_profile_id')
                ->nullable()
                ->constrained('plant_growing_profiles')
                ->restrictOnDelete();

            $table->string('growth_stage', 50);

            $table->decimal('nitrogen_kg_per_hectare', 10, 3)->nullable();
            $table->decimal('phosphorus_p2o5_kg_per_hectare', 10, 3)->nullable();
            $table->decimal('potassium_k2o_kg_per_hectare', 10, 3)->nullable();

            $table->text('instructions_ar')->nullable();
            $table->text('instructions_en')->nullable();

            $table->string('publication_status', 20)->default('draft');
            $table->timestamps();
        });

        Schema::create('plant_health_conditions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('slug', 150)->unique();

            $table->string('name_ar', 150);
            $table->string('name_en', 150);

            $table->string('scientific_name', 200)->nullable();
            $table->string('condition_type', 40);
            $table->string('severity', 30)->nullable();

            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();

            $table->text('symptoms_ar')->nullable();
            $table->text('symptoms_en')->nullable();

            $table->text('causes_ar')->nullable();
            $table->text('causes_en')->nullable();

            $table->text('prevention_ar')->nullable();
            $table->text('prevention_en')->nullable();

            $table->string('publication_status', 20)->default('draft');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['condition_type', 'publication_status']);
        });

        Schema::create('plant_health_condition_species', function (Blueprint $table) {
            $table->id();

            $table->foreignId('plant_health_condition_id')
                ->constrained('plant_health_conditions')
                ->restrictOnDelete();

            $table->foreignId('plant_species_id')
                ->constrained('plant_species')
                ->restrictOnDelete();

            $table->string('susceptibility', 30)->nullable();
            $table->timestamps();

            $table->unique(
                ['plant_health_condition_id', 'plant_species_id'],
                'plant_condition_species_unique'
            );
        });

        Schema::create('plant_treatments', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('plant_health_condition_id')
                ->constrained('plant_health_conditions')
                ->restrictOnDelete();

            $table->foreignId('plant_species_id')
                ->nullable()
                ->constrained('plant_species')
                ->restrictOnDelete();

            $table->string('treatment_type', 40);
            $table->string('name_ar', 150);
            $table->string('name_en', 150);

            $table->text('instructions_ar')->nullable();
            $table->text('instructions_en')->nullable();

            $table->text('warnings_ar')->nullable();
            $table->text('warnings_en')->nullable();

            $table->boolean('requires_specialist')->default(true);

            $table->string('publication_status', 20)->default('draft');
            $table->timestamps();
        });

        Schema::create('scientific_sources', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->string('title', 500);
            $table->string('publisher', 200)->nullable();
            $table->text('authors')->nullable();

            $table->string('source_type', 40);
            $table->string('language', 10)->nullable();

            $table->text('url')->nullable();
            $table->string('doi', 255)->nullable()->unique();

            $table->date('published_on')->nullable();
            $table->date('accessed_on')->nullable();

            $table->string('verification_status', 20)
                ->default('pending');

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('agricultural_citations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('scientific_source_id')
                ->constrained('scientific_sources')
                ->restrictOnDelete();

            $table->string('citable_type', 80);
            $table->unsignedBigInteger('citable_id');

            $table->string('page_reference', 100)->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['citable_type', 'citable_id'],
                'agricultural_citation_target_index'
            );

            $table->unique(
                ['scientific_source_id', 'citable_type', 'citable_id'],
                'agricultural_citation_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agricultural_citations');
        Schema::dropIfExists('scientific_sources');
        Schema::dropIfExists('plant_treatments');
        Schema::dropIfExists('plant_health_condition_species');
        Schema::dropIfExists('plant_health_conditions');
        Schema::dropIfExists('plant_nutrition_profiles');
        Schema::dropIfExists('plant_irrigation_profiles');
        Schema::dropIfExists('plant_growing_seasons');
        Schema::dropIfExists('plant_growing_profiles');
        Schema::dropIfExists('climate_zones');
        Schema::dropIfExists('soil_types');
        Schema::dropIfExists('plant_varieties');
        Schema::dropIfExists('plant_species');
        Schema::dropIfExists('plant_families');
    }
};
