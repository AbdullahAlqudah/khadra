<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // KHADRA_RESUMABLE_PROCUREMENT
    public function up(): void
    {
        if (!Schema::hasTable('purchase_requests')) {
            Schema::create('purchase_requests', function (Blueprint $table) {
                $table->id();
                $table->ulid('public_id')->unique();
    
                $table->foreignId('organization_id')
                    ->constrained()->restrictOnDelete();
    
                $table->foreignId('requested_by')
                    ->constrained('users')->restrictOnDelete();
    
                $table->foreignId('approved_by')
                    ->nullable()->constrained('users')->restrictOnDelete();
    
                $table->string('reference', 50);
                $table->string('status', 20)->default('draft');
                $table->date('required_at')->nullable();
                $table->text('notes')->nullable();
                $table->text('decision_reason')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();
    
                $table->unique(
                    ['organization_id', 'reference'],
                    'purchase_request_org_ref_unique'
                );
    
                $table->index(
                    ['organization_id', 'status'],
                    'purchase_request_org_status_idx'
                );
            });
        }

        if (!Schema::hasTable('purchase_request_lines')) {
            Schema::create('purchase_request_lines', function (Blueprint $table) {
                $table->id();
    
                $table->foreignId('purchase_request_id')
                    ->constrained()->restrictOnDelete();
    
                $table->foreignId('product_variant_id')
                    ->constrained()->restrictOnDelete();
    
                $table->unsignedBigInteger('quantity_milli');
                $table->text('notes')->nullable();
                $table->timestamps();
    
                $table->unique(
                    ['purchase_request_id', 'product_variant_id'],
                    'purchase_request_variant_unique'
                );
            });
        }

        if (!Schema::hasTable('purchase_orders')) {
            Schema::create('purchase_orders', function (Blueprint $table) {
                $table->id();
                $table->ulid('public_id')->unique();
    
                $table->foreignId('organization_id')
                    ->constrained(indexName: 'fk_proc_po_organization')->restrictOnDelete();
    
                $table->foreignId('purchase_request_id')
                    ->constrained()->restrictOnDelete();
    
                $table->foreignId('supplier_profile_id')
                    ->constrained()->restrictOnDelete();
    
                $table->foreignId('warehouse_id')
                    ->constrained()->restrictOnDelete();
    
                $table->foreignId('currency_id')
                    ->constrained(indexName: 'fk_proc_po_currency')->restrictOnDelete();
    
                $table->foreignId('created_by')
                    ->constrained('users', indexName: 'fk_proc_po_creator')->restrictOnDelete();
    
                $table->string('reference', 50);
                $table->string('request_key', 80);
                $table->string('status', 25)->default('draft');
    
                $table->decimal('subtotal', 20, 6)->default(0);
                $table->decimal('tax_total', 20, 6)->default(0);
                $table->decimal('discount_total', 20, 6)->default(0);
                $table->decimal('grand_total', 20, 6)->default(0);
    
                $table->date('expected_delivery_at')->nullable();
                $table->timestamp('ordered_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
    
                $table->unique(
                    ['organization_id', 'reference'],
                    'purchase_order_org_ref_unique'
                );
    
                $table->unique(
                    ['organization_id', 'request_key'],
                    'purchase_order_org_key_unique'
                );
    
                $table->index(
                    ['organization_id', 'status'],
                    'purchase_order_org_status_idx'
                );
            });
        }

        if (!Schema::hasTable('purchase_order_lines')) {
            Schema::create('purchase_order_lines', function (Blueprint $table) {
                $table->id();
    
                $table->foreignId('purchase_order_id')
                    ->constrained(indexName: 'fk_proc_line_po')->restrictOnDelete();
    
                $table->foreignId('purchase_request_line_id')
                    ->constrained()->restrictOnDelete();
    
                $table->foreignId('product_variant_id')
                    ->constrained()->restrictOnDelete();
    
                $table->unsignedBigInteger('quantity_milli');
                $table->unsignedBigInteger('received_milli')->default(0);
    
                $table->decimal('unit_price', 20, 6);
                $table->decimal('tax_amount', 20, 6)->default(0);
                $table->decimal('discount_amount', 20, 6)->default(0);
                $table->decimal('line_total', 20, 6);
    
                $table->timestamps();
    
                $table->unique(
                    ['purchase_order_id', 'purchase_request_line_id'],
                    'purchase_order_request_line_unique'
                );
            });
        }

        if (!Schema::hasTable('goods_receipts')) {
            Schema::create('goods_receipts', function (Blueprint $table) {
                $table->id();
                $table->ulid('public_id')->unique();
    
                $table->foreignId('organization_id')
                    ->constrained()->restrictOnDelete();
    
                $table->foreignId('purchase_order_id')
                    ->constrained(indexName: 'fk_proc_gr_po')->restrictOnDelete();
    
                $table->foreignId('warehouse_id')
                    ->constrained()->restrictOnDelete();
    
                $table->foreignId('received_by')
                    ->constrained('users', indexName: 'fk_proc_gr_receiver')->restrictOnDelete();
    
                $table->string('reference', 50);
                $table->string('request_key', 80);
                $table->string('status', 20)->default('draft');
                $table->timestamp('received_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
    
                $table->unique(
                    ['organization_id', 'reference'],
                    'goods_receipt_org_ref_unique'
                );
    
                $table->unique(
                    ['organization_id', 'request_key'],
                    'goods_receipt_org_key_unique'
                );
            });
        }

        if (!Schema::hasTable('goods_receipt_lines')) {
            Schema::create('goods_receipt_lines', function (Blueprint $table) {
                $table->id();
    
                $table->foreignId('goods_receipt_id')
                    ->constrained(indexName: 'fk_proc_gr_line_receipt')->restrictOnDelete();
    
                $table->foreignId('purchase_order_line_id')
                    ->constrained(indexName: 'fk_proc_gr_line_order_line')->restrictOnDelete();
    
                $table->foreignId('stock_balance_id')
                    ->nullable()->constrained()->restrictOnDelete();
    
                $table->unsignedBigInteger('received_milli');
                $table->unsignedBigInteger('accepted_milli')->default(0);
                $table->unsignedBigInteger('rejected_milli')->default(0);
    
                $table->string('batch_number', 100)->nullable();
                $table->date('manufactured_at')->nullable();
                $table->date('expires_at')->nullable();
    
                $table->text('inspection_notes')->nullable();
                $table->timestamps();
    
                $table->unique(
                    ['goods_receipt_id', 'purchase_order_line_id'],
                    'goods_receipt_order_line_unique'
                );
            });
        }

        if (!DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TABLE_NAME', 'purchase_request_lines')
            ->where('CONSTRAINT_NAME', 'chk_pr_quantity')
            ->where('CONSTRAINT_TYPE', 'CHECK')
            ->exists()) {
            DB::statement(
                'ALTER TABLE purchase_request_lines
                ADD CONSTRAINT chk_pr_quantity
                CHECK (quantity_milli > 0)'
            );
        }

        if (!DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TABLE_NAME', 'purchase_order_lines')
            ->where('CONSTRAINT_NAME', 'chk_po_quantity')
            ->where('CONSTRAINT_TYPE', 'CHECK')
            ->exists()) {
            DB::statement(
                'ALTER TABLE purchase_order_lines
                ADD CONSTRAINT chk_po_quantity
                CHECK (
                    quantity_milli > 0
                    AND received_milli <= quantity_milli
                )'
            );
        }

        if (!DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TABLE_NAME', 'purchase_order_lines')
            ->where('CONSTRAINT_NAME', 'chk_po_amounts')
            ->where('CONSTRAINT_TYPE', 'CHECK')
            ->exists()) {
            DB::statement(
                'ALTER TABLE purchase_order_lines
                ADD CONSTRAINT chk_po_amounts
                CHECK (
                    unit_price >= 0
                    AND tax_amount >= 0
                    AND discount_amount >= 0
                    AND line_total >= 0
                )'
            );
        }

        if (!DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TABLE_NAME', 'goods_receipt_lines')
            ->where('CONSTRAINT_NAME', 'chk_gr_quantity')
            ->where('CONSTRAINT_TYPE', 'CHECK')
            ->exists()) {
            DB::statement(
                'ALTER TABLE goods_receipt_lines
                ADD CONSTRAINT chk_gr_quantity
                CHECK (
                    received_milli > 0
                    AND accepted_milli + rejected_milli = received_milli
                )'
            );
        }
    }

    public function down(): void
    {
        foreach ([
            'goods_receipt_lines',
            'goods_receipts',
            'purchase_order_lines',
            'purchase_orders',
            'purchase_request_lines',
            'purchase_requests',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
