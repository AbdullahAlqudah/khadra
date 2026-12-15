<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('country_id')
                ->constrained('countries')
                ->restrictOnDelete();

            $table->foreignId('governorate_id')
                ->nullable()
                ->constrained('governorates')
                ->restrictOnDelete();

            $table->foreignId('district_id')
                ->nullable()
                ->constrained('districts')
                ->restrictOnDelete();

            $table->foreignId('locality_id')
                ->nullable()
                ->constrained('localities')
                ->restrictOnDelete();

            $table->string('street_name', 255)->nullable();
            $table->string('building_number', 50)->nullable();
            $table->string('floor_number', 30)->nullable();
            $table->string('apartment_number', 30)->nullable();
            $table->string('postal_code', 20)->nullable();

            $table->string('address_line', 500);

            $table->string('landmark', 255)->nullable();

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->text('additional_details')->nullable();

            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE addresses
            ADD CONSTRAINT chk_address_coordinates
            CHECK (
                (
                    latitude IS NULL
                    AND longitude IS NULL
                )
                OR
                (
                    latitude IS NOT NULL
                    AND longitude IS NOT NULL
                    AND latitude BETWEEN -90 AND 90
                    AND longitude BETWEEN -180 AND 180
                )
            )
        ");

        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();

            $table->foreignId('address_id')
                ->constrained('addresses')
                ->restrictOnDelete();

            $table->string('label', 100)->nullable();

            $table->string('address_type', 30)
                ->default('shipping');

            $table->string('recipient_name', 150)->nullable();
            $table->string('recipient_phone', 30)->nullable();

            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                ['customer_id', 'address_id', 'address_type'],
                'customer_address_type_unique'
            );
        });

        Schema::create('organization_addresses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->foreignId('address_id')
                ->constrained('addresses')
                ->restrictOnDelete();

            $table->string('label', 100)->nullable();

            $table->string('address_type', 30);

            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                ['organization_id', 'address_id', 'address_type'],
                'organization_address_type_unique'
            );
        });

        Schema::create('partner_addresses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('partner_id')
                ->constrained('partners')
                ->restrictOnDelete();

            $table->foreignId('address_id')
                ->constrained('addresses')
                ->restrictOnDelete();

            $table->string('label', 100)->nullable();

            $table->string('address_type', 30);

            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                ['partner_id', 'address_id', 'address_type'],
                'partner_address_type_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_addresses');
        Schema::dropIfExists('organization_addresses');
        Schema::dropIfExists('customer_addresses');
        Schema::dropIfExists('addresses');
    }
};
