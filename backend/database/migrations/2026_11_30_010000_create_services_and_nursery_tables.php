<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agricultural_services', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('organization_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('service_type', 40);
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->index(['organization_id', 'is_active']);
        });

        Schema::create('agricultural_service_requests', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('agricultural_service_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained()
                ->restrictOnDelete();

            $table->text('description');
            $table->string('country_code', 2);
            $table->string('region', 150);
            $table->date('preferred_date')->nullable();
            $table->date('scheduled_date')->nullable();
            $table->string('status', 30)->default('requested');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('agricultural_service_quotes', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('agricultural_service_request_id')
                ->constrained('agricultural_service_requests', 'id', 'asq_request_fk')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->decimal('amount', 18, 3);
            $table->char('currency_code', 3);
            $table->text('scope');
            $table->date('valid_until');
            $table->string('status', 20)->default('offered');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->index(
                ['agricultural_service_request_id', 'status'],
                'asq_request_status_idx'
            );
        });

        Schema::create('nursery_production_batches', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('organization_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('plant_species_id')
                ->constrained('plant_species')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('reference', 80);
            $table->string('propagation_method', 30);
            $table->unsignedInteger('initial_quantity');
            $table->unsignedInteger('lost_quantity')->default(0);
            $table->date('started_on');
            $table->date('expected_ready_on')->nullable();
            $table->string('stage', 30)->default('propagation');
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(
                ['organization_id', 'reference'],
                'npb_org_reference_unique'
            );
        });

        Schema::create('nursery_batch_events', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('nursery_production_batch_id')
                ->constrained('nursery_production_batches', 'id', 'nbe_batch_fk')
                ->restrictOnDelete();

            $table->foreignId('actor_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('request_key', 80);
            $table->string('event_type', 30);
            $table->unsignedInteger('quantity')->nullable();
            $table->string('stage', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(
                ['nursery_production_batch_id', 'request_key'],
                'nbe_batch_request_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nursery_batch_events');
        Schema::dropIfExists('nursery_production_batches');
        Schema::dropIfExists('agricultural_service_quotes');
        Schema::dropIfExists('agricultural_service_requests');
        Schema::dropIfExists('agricultural_services');
    }
};