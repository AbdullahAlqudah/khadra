<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('procurement_reorder_policies')) {
            Schema::create('procurement_reorder_policies', function (Blueprint $table) {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->foreignId('organization_id')->constrained()->restrictOnDelete();
                $table->unsignedBigInteger('warehouse_id');
                $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
                $table->unsignedBigInteger('trigger_milli');
                $table->unsignedBigInteger('target_milli');
                $table->unsignedInteger('version')->default(1);
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();

                $table->unique(
                    ['organization_id', 'warehouse_id', 'product_variant_id'],
                    'proc_reorder_scope_unique'
                );

                $table->unique(
                    ['id', 'organization_id', 'warehouse_id', 'product_variant_id'],
                    'proc_reorder_reference_unique'
                );

                $table->foreign(
                    ['organization_id', 'warehouse_id'],
                    'proc_reorder_warehouse_fk'
                )->references(['organization_id', 'id'])
                    ->on('warehouses')->restrictOnDelete();
            });
        }

        if (!Schema::hasTable('procurement_replenishment_origins')) {
            Schema::create('procurement_replenishment_origins', function (Blueprint $table) {
                $table->id();
                $table->foreignId('purchase_request_id')->unique()
                    ->constrained()->restrictOnDelete();
                $table->foreignId('organization_id')->constrained()->restrictOnDelete();
                $table->unsignedBigInteger('warehouse_id');
                $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
                $table->unsignedBigInteger('reorder_policy_id')->nullable();
                $table->unsignedInteger('policy_version')->nullable();
                $table->unsignedBigInteger('trigger_milli');
                $table->unsignedBigInteger('target_milli');
                $table->unsignedBigInteger('projected_milli');
                $table->unsignedBigInteger('recommended_milli');
                $table->timestamps();

                $table->foreign(
                    ['organization_id', 'warehouse_id'],
                    'proc_origin_warehouse_fk'
                )->references(['organization_id', 'id'])
                    ->on('warehouses')->restrictOnDelete();

                $table->foreign(
                    ['reorder_policy_id', 'organization_id', 'warehouse_id', 'product_variant_id'],
                    'proc_origin_policy_scope_fk'
                )->references(['id', 'organization_id', 'warehouse_id', 'product_variant_id'])
                    ->on('procurement_reorder_policies')->restrictOnDelete();

                $table->index(
                    ['organization_id', 'warehouse_id', 'product_variant_id'],
                    'proc_origin_scope_idx'
                );
            });
        }

        if (
            !Schema::hasColumns('procurement_reorder_policies', [
                'public_id', 'version', 'trigger_milli', 'target_milli', 'is_active',
            ]) ||
            !Schema::hasColumns('procurement_replenishment_origins', [
                'purchase_request_id', 'warehouse_id', 'reorder_policy_id',
                'policy_version', 'recommended_milli',
            ])
        ) {
            throw new RuntimeException('Incomplete procurement planning schema.');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('procurement_replenishment_origins');
        Schema::dropIfExists('procurement_reorder_policies');
    }
};
