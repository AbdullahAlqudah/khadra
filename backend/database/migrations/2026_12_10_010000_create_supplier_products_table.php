<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_products', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('supplier_profile_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('currency_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('product_variant_id')
                ->nullable()
                ->constrained()
                ->restrictOnDelete();

            $table->string('sku', 80);
            $table->string('name_ar', 200);
            $table->string('name_en', 200)->nullable();
            $table->text('description')->nullable();
            $table->string('unit', 40);

            $table->decimal('unit_price', 18, 6);
            $table->decimal('available_quantity', 18, 3)->default(0);
            $table->decimal('minimum_order_quantity', 18, 3)->default(1);

            $table->unsignedSmallInteger('lead_time_days')->default(0);
            $table->string('status', 20)->default('draft');

            $table->timestamps();

            $table->unique(
                ['supplier_profile_id', 'sku'],
                'supplier_products_profile_sku_unique'
            );

            $table->index(
                ['supplier_profile_id', 'status'],
                'supplier_products_profile_status_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_products');
    }
};