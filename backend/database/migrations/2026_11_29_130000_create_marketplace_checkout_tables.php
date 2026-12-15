<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createIfMissing('seller_listings', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('partner_activity_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_balance_id')->constrained()->restrictOnDelete();
            $table->foreignId('currency_id')->constrained('currencies')->restrictOnDelete();
            $table->unsignedBigInteger('unit_price_minor');
            $table->boolean('is_active')->default(true);
            $table->unique(['stock_balance_id', 'partner_activity_id']);
            $table->timestamps();
        });
        $this->createIfMissing('marketplace_cart_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('seller_listing_id')->constrained()->restrictOnDelete();
            $table->foreignId('currency_id')->constrained('currencies')->restrictOnDelete();
            $table->unsignedBigInteger('unit_price_minor');
            $table->unsignedSmallInteger('quantity');
            $table->unique(['customer_id', 'seller_listing_id']);
            $table->timestamps();
        });
        $this->createIfMissing('marketplace_orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('placed_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('currency_id')->constrained('currencies')->restrictOnDelete();
            $table->string('request_key', 80);
            $table->string('status', 30)->default('pending_payment');
            $table->unsignedBigInteger('total_minor');
            $table->dateTime('expires_at');
            $table->unique(['customer_id', 'request_key']);
            $table->index(['status', 'expires_at']);
            $table->timestamps();
        });
        $this->createIfMissing('marketplace_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketplace_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('seller_listing_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_reservation_id')->constrained()->restrictOnDelete();
            $table->string('sku', 80);
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->unsignedBigInteger('unit_price_minor');
            $table->unsignedSmallInteger('quantity');
        });
        if (!Schema::hasIndex('marketplace_order_lines', 'uq_marketplace_order_listing')) {
            Schema::table('marketplace_order_lines', fn (Blueprint $table) =>
                $table->unique(['marketplace_order_id', 'seller_listing_id'], 'uq_marketplace_order_listing'));
        }
        if (!Schema::hasIndex('marketplace_order_lines', 'uq_marketplace_order_reservation')) {
            Schema::table('marketplace_order_lines', fn (Blueprint $table) =>
                $table->unique('stock_reservation_id', 'uq_marketplace_order_reservation'));
        }
        DB::statement('ALTER TABLE seller_listings ADD CONSTRAINT chk_listing_price CHECK (unit_price_minor > 0)');
        DB::statement('ALTER TABLE marketplace_cart_lines ADD CONSTRAINT chk_cart_line_quantity CHECK (quantity > 0)');
        DB::statement('ALTER TABLE marketplace_order_lines ADD CONSTRAINT chk_order_line_quantity CHECK (quantity > 0)');
    }

    private function createIfMissing(string $table, Closure $definition): void
    {
        if (!Schema::hasTable($table)) {
            Schema::create($table, $definition);
        }
    }

    public function down(): void
    {
        foreach (['marketplace_order_lines', 'marketplace_orders', 'marketplace_cart_lines', 'seller_listings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
