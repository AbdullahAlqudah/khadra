<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'subscription_plans',
            'subscription_plan_features',
            'user_subscriptions',
            'fleet_vehicles',
            'fleet_drivers',
            'logistics_deliveries',
            'delivery_events',
            'agricultural_equipment',
            'equipment_maintenance',
            'equipment_rentals',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                throw new RuntimeException("Unexpected existing table: {$table}");
            }
        }

        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 50)->unique();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->foreignId('currency_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('price_minor');
            $table->string('billing_interval', 20);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('subscription_plan_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_plan_id')
                ->constrained()->restrictOnDelete();
            $table->string('feature_code', 80);
            $table->unsignedInteger('feature_limit')->nullable();
            $table->timestamps();

            $table->unique(
                ['subscription_plan_id', 'feature_code'],
                'subscription_feature_unique'
            );
        });

        Schema::create('user_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('subscription_plan_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('activated_by')->nullable()
                ->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('price_minor');
            $table->char('currency', 3);
            $table->unsignedTinyInteger('currency_decimals');
            $table->string('billing_interval', 20);
            $table->json('features_snapshot');
            $table->string('status', 30)->default('pending');
            $table->string('request_key', 80);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'request_key']);
            $table->index(['user_id', 'status', 'ends_at']);
        });

        Schema::create('fleet_vehicles', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')
                ->constrained()->restrictOnDelete();
            $table->string('registration_number', 50);
            $table->string('vehicle_type', 50);
            $table->decimal('capacity_kg', 12, 3)->nullable();
            $table->string('status', 30)->default('available');
            $table->timestamps();

            $table->unique(
                ['organization_id', 'registration_number'],
                'fleet_registration_unique'
            );
        });

        Schema::create('fleet_drivers', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('license_expires_on');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['organization_id', 'user_id']);
        });

        Schema::create('logistics_deliveries', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('marketplace_shipment_id')->nullable()
                ->unique()->constrained()->restrictOnDelete();
            $table->foreignId('fleet_vehicle_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('fleet_driver_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('created_by')
                ->constrained('users')->restrictOnDelete();
            $table->string('origin', 255);
            $table->string('destination', 255);
            $table->dateTime('scheduled_at');
            $table->dateTime('completed_at')->nullable();
            $table->string('status', 30)->default('scheduled');
            $table->timestamps();
        });

        Schema::create('delivery_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('logistics_delivery_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('actor_user_id')
                ->constrained('users')->restrictOnDelete();
            $table->string('status', 30);
            $table->text('notes')->nullable();
            $table->dateTime('occurred_at');
        });

        Schema::create('agricultural_equipment', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('currency_id')
                ->constrained()->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('equipment_type', 50);
            $table->unsignedBigInteger('daily_rate_minor');
            $table->string('status', 30)->default('available');
            $table->boolean('is_rentable')->default(false);
            $table->timestamps();

            $table->unique(['organization_id', 'code']);
        });

        Schema::create('equipment_maintenance', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('equipment_id')
                ->constrained('agricultural_equipment')->restrictOnDelete();
            $table->foreignId('created_by')
                ->constrained('users')->restrictOnDelete();
            $table->string('maintenance_type', 30);
            $table->text('description');
            $table->dateTime('scheduled_at');
            $table->dateTime('completed_at')->nullable();
            $table->string('status', 30)->default('scheduled');
            $table->timestamps();
        });

        Schema::create('equipment_rentals', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('equipment_id')
                ->constrained('agricultural_equipment')->restrictOnDelete();
            $table->foreignId('user_id')
                ->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedInteger('rental_days');
            $table->unsignedBigInteger('daily_rate_minor');
            $table->unsignedBigInteger('total_minor');
            $table->char('currency', 3);
            $table->unsignedTinyInteger('currency_decimals');
            $table->string('request_key', 80);
            $table->string('status', 30)->default('requested');
            $table->dateTime('returned_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'request_key']);
            $table->index(['equipment_id', 'status', 'starts_on', 'ends_on']);
        });
    }

    public function down(): void
    {
        foreach ([
            'equipment_rentals',
            'equipment_maintenance',
            'agricultural_equipment',
            'delivery_events',
            'logistics_deliveries',
            'fleet_drivers',
            'fleet_vehicles',
            'user_subscriptions',
            'subscription_plan_features',
            'subscription_plans',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};