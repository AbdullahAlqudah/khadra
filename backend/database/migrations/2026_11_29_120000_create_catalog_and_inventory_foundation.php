<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('parent_id')->nullable()->constrained('product_categories')->restrictOnDelete();
            $table->string('slug', 120)->unique();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_category_id')->constrained()->restrictOnDelete();
            $table->string('slug', 120)->unique();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->string('sku', 80)->unique();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['organization_id', 'code']);
            $table->unique(['organization_id', 'id']);
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['organization_id', 'product_variant_id']);
            $table->unique(['organization_id', 'id']);
        });

        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('inventory_item_id');
            $table->bigInteger('on_hand_milli')->default(0);
            $table->bigInteger('reserved_milli')->default(0);
            $table->timestamps();
            $table->unique(['warehouse_id', 'inventory_item_id']);
            $table->foreign(['organization_id', 'warehouse_id'])->references(['organization_id', 'id'])->on('warehouses');
            $table->foreign(['organization_id', 'inventory_item_id'])->references(['organization_id', 'id'])->on('inventory_items');
        });

        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('stock_balance_id')->constrained()->restrictOnDelete();
            $table->string('request_key', 80);
            $table->bigInteger('quantity_milli');
            $table->string('status', 20)->default('held');
            $table->dateTime('expires_at');
            $table->timestamps();
            $table->unique(['stock_balance_id', 'request_key']);
            $table->index(['status', 'expires_at']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_balance_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_reservation_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('request_key', 80)->nullable();
            $table->string('kind', 20);
            $table->bigInteger('on_hand_delta_milli');
            $table->bigInteger('reserved_delta_milli');
            $table->string('reason', 255)->nullable();
            $table->timestamp('created_at');
            $table->unique(['stock_balance_id', 'request_key']);
        });

        DB::statement('ALTER TABLE stock_balances ADD CONSTRAINT chk_stock_balance CHECK (reserved_milli >= 0 AND on_hand_milli >= reserved_milli)');
        DB::statement('ALTER TABLE stock_reservations ADD CONSTRAINT chk_stock_reservation CHECK (quantity_milli > 0)');
    }

    public function down(): void
    {
        foreach (['stock_movements', 'stock_reservations', 'stock_balances', 'inventory_items', 'warehouses', 'product_variants', 'products', 'product_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
