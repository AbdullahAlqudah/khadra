<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_plant_links', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->unique()
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('plant_species_id')
                ->constrained('plant_species')
                ->restrictOnDelete();

            $table->foreignId('plant_variety_id')
                ->nullable()
                ->constrained('plant_varieties')
                ->restrictOnDelete();

            $table->string('verification_status', 20)
                ->default('pending');

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('verified_at')->nullable();

            $table->timestamps();
        });

        Schema::create('product_attributes', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 80)->unique();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);

            $table->string('data_type', 20);

            $table->foreignId('unit_id')
                ->nullable()
                ->constrained('units')
                ->restrictOnDelete();

            $table->decimal('minimum_value', 18, 6)->nullable();
            $table->decimal('maximum_value', 18, 6)->nullable();

            $table->boolean('is_filterable')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });

        Schema::create('product_attribute_options', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_attribute_id')
                ->constrained('product_attributes')
                ->restrictOnDelete();

            $table->string('code', 80);
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->unique(
                ['product_attribute_id', 'code'],
                'pa_option_code_unique'
            );

            $table->unique(
                ['product_attribute_id', 'id'],
                'pa_option_attribute_id_unique'
            );

            $table->timestamps();
        });

        Schema::create('category_attributes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_category_id')
                ->constrained('product_categories')
                ->restrictOnDelete();

            $table->foreignId('product_attribute_id')
                ->constrained('product_attributes')
                ->restrictOnDelete();

            $table->string('value_scope', 20)->default('product');
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);

            $table->unique(
                ['product_category_id', 'product_attribute_id'],
                'category_attribute_unique'
            );

            $table->timestamps();
        });

        Schema::create('product_attribute_values', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('product_attribute_id')
                ->constrained('product_attributes')
                ->restrictOnDelete();

            $table->unsignedBigInteger('option_id')->nullable();

            $table->foreign(
                ['product_attribute_id', 'option_id'],
                'pav_option_fk'
            )->references(
                ['product_attribute_id', 'id']
            )->on('product_attribute_options')->restrictOnDelete();

            $table->text('value_text_ar')->nullable();
            $table->text('value_text_en')->nullable();
            $table->decimal('value_number', 18, 6)->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->date('value_date')->nullable();

            $table->unique(
                ['product_id', 'product_attribute_id'],
                'product_attribute_value_unique'
            );

            $table->index(
                ['product_attribute_id', 'value_number'],
                'pav_number_index'
            );

            $table->timestamps();
        });

        Schema::create('product_variant_attribute_values', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete();

            $table->foreignId('product_attribute_id')
                ->constrained('product_attributes')
                ->restrictOnDelete();

            $table->unsignedBigInteger('option_id')->nullable();

            $table->foreign(
                ['product_attribute_id', 'option_id'],
                'pvav_option_fk'
            )->references(
                ['product_attribute_id', 'id']
            )->on('product_attribute_options')->restrictOnDelete();

            $table->text('value_text_ar')->nullable();
            $table->text('value_text_en')->nullable();
            $table->decimal('value_number', 18, 6)->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->date('value_date')->nullable();

            $table->unique(
                ['product_variant_id', 'product_attribute_id'],
                'variant_attribute_value_unique'
            );

            $table->index(
                ['product_attribute_id', 'value_number'],
                'pvav_number_index'
            );

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variant_attribute_values');
        Schema::dropIfExists('product_attribute_values');
        Schema::dropIfExists('category_attributes');
        Schema::dropIfExists('product_attribute_options');
        Schema::dropIfExists('product_attributes');
        Schema::dropIfExists('product_plant_links');
    }
};