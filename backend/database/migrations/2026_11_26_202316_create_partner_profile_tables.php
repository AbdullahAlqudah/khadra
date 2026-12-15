<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_profiles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('partner_activity_id')
                ->unique()
                ->constrained('partner_activities')
                ->restrictOnDelete();

            $table->string('supplier_type', 30)
                ->default('local');

            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();

            $table->unsignedInteger('default_lead_time_days')
                ->nullable();

            $table->unsignedInteger('default_payment_term_days')
                ->default(0);

            $table->boolean('supports_wholesale')->default(true);

            $table->boolean('supports_import')->default(false);

            $table->boolean('provides_delivery')->default(false);

            $table->timestamps();
        });

        Schema::create('nursery_profiles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('partner_activity_id')
                ->unique()
                ->constrained('partner_activities')
                ->restrictOnDelete();

            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();

            $table->boolean('produces_plants')->default(false);

            $table->boolean('sells_retail')->default(true);

            $table->boolean('sells_wholesale')->default(false);

            $table->boolean('supports_custom_production')
                ->default(false);

            $table->boolean('provides_delivery')->default(false);

            $table->boolean('allows_customer_visits')
                ->default(false);

            $table->timestamps();
        });

        Schema::create('service_provider_profiles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('partner_activity_id')
                ->unique()
                ->constrained('partner_activities')
                ->restrictOnDelete();

            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();

            $table->unsignedSmallInteger('years_of_experience')
                ->nullable();

            $table->boolean('provides_on_site_services')
                ->default(true);

            $table->boolean('provides_remote_services')
                ->default(false);

            $table->boolean('supports_maintenance_contracts')
                ->default(false);

            $table->boolean('supports_custom_quotations')
                ->default(true);

            $table->boolean('supports_emergency_services')
                ->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_provider_profiles');
        Schema::dropIfExists('nursery_profiles');
        Schema::dropIfExists('supplier_profiles');
    }
};
