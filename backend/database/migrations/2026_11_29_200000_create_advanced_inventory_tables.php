<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_locations', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('warehouse_id')
                ->constrained()->restrictOnDelete();

            $table->string('code', 50);
            $table->string('name_ar', 150);
            $table->string('name_en', 150);

            $table->string('zone', 50)->nullable();
            $table->string('aisle', 50)->nullable();
            $table->string('rack', 50)->nullable();
            $table->string('shelf', 50)->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                ['warehouse_id', 'code'],
                'wh_locations_code_unique'
            );
        });

        Schema::create('stock_batches', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('stock_balance_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('goods_receipt_line_id')
                ->nullable()
                ->constrained()->restrictOnDelete();

            $table->string('batch_number', 100);

            $table->date('manufactured_at')->nullable();
            $table->date('expires_at')->nullable();

            $table->unsignedBigInteger('quantity_milli')
                ->default(0);

            $table->string('status', 25)->default('available');

            $table->timestamps();

            $table->index(
                ['stock_balance_id', 'batch_number'],
                'stock_batches_balance_number_idx'
            );

            $table->index(
                ['status', 'expires_at'],
                'stock_batches_expiry_idx'
            );
        });

        Schema::create('material_issues', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('organization_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('warehouse_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('issued_by')
                ->constrained('users')->restrictOnDelete();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')->restrictOnDelete();

            $table->string('reference', 50);
            $table->string('request_key', 80);
            $table->string('status', 25)->default('draft');
            $table->string('purpose', 255);
            $table->text('notes')->nullable();

            $table->timestamp('issued_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['organization_id', 'reference'],
                'material_issues_reference_unique'
            );

            $table->unique(
                ['organization_id', 'request_key'],
                'material_issues_request_unique'
            );

            $table->index(['organization_id', 'status']);
        });

        Schema::create('material_issue_lines', function (Blueprint $table) {
            $table->id();

            $table->foreignId('material_issue_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('stock_balance_id')
                ->constrained()->restrictOnDelete();

            $table->unsignedBigInteger('quantity_milli');
            $table->unsignedBigInteger('returned_milli')->default(0);

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(
                ['material_issue_id', 'stock_balance_id'],
                'material_issue_balance_unique'
            );
        });

        Schema::create('material_returns', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('organization_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('material_issue_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('returned_by')
                ->constrained('users')->restrictOnDelete();

            $table->string('reference', 50);
            $table->string('request_key', 80);
            $table->string('status', 25)->default('draft');
            $table->text('notes')->nullable();

            $table->timestamp('returned_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['organization_id', 'reference'],
                'material_returns_reference_unique'
            );

            $table->unique(
                ['organization_id', 'request_key'],
                'material_returns_request_unique'
            );
        });

        Schema::create('material_return_lines', function (Blueprint $table) {
            $table->id();

            $table->foreignId('material_return_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('material_issue_line_id')
                ->constrained()->restrictOnDelete();

            $table->unsignedBigInteger('quantity_milli');
            $table->string('condition', 25)->default('good');
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['material_return_id', 'material_issue_line_id'],
                'material_return_issue_line_unique'
            );
        });

        Schema::create('stock_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('organization_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('warehouse_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')->restrictOnDelete();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')->restrictOnDelete();

            $table->string('reference', 50);
            $table->string('status', 25)->default('draft');
            $table->text('notes')->nullable();

            $table->timestamp('counted_at')->nullable();
            $table->timestamp('posted_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['organization_id', 'reference'],
                'stock_recon_reference_unique'
            );
        });

        Schema::create('stock_reconciliation_lines', function (Blueprint $table) {
            $table->id();

            $table->foreignId('stock_reconciliation_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('stock_balance_id')
                ->constrained()->restrictOnDelete();

            $table->unsignedBigInteger('expected_milli');
            $table->unsignedBigInteger('counted_milli');

            $table->text('reason')->nullable();
            $table->timestamps();

            $table->unique(
                ['stock_reconciliation_id', 'stock_balance_id'],
                'stock_recon_balance_unique'
            );
        });

        Schema::create('stock_write_offs', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('organization_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('stock_balance_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('stock_batch_id')
                ->nullable()
                ->constrained()->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')->restrictOnDelete();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')->restrictOnDelete();

            $table->string('reference', 50);
            $table->string('request_key', 80);

            $table->string('type', 25);
            $table->unsignedBigInteger('quantity_milli');

            $table->string('status', 25)->default('draft');
            $table->text('reason');

            $table->timestamp('posted_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['organization_id', 'reference'],
                'stock_write_off_reference_unique'
            );

            $table->unique(
                ['organization_id', 'request_key'],
                'stock_write_off_request_unique'
            );

            $table->index(['organization_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_write_offs');
        Schema::dropIfExists('stock_reconciliation_lines');
        Schema::dropIfExists('stock_reconciliations');
        Schema::dropIfExists('material_return_lines');
        Schema::dropIfExists('material_returns');
        Schema::dropIfExists('material_issue_lines');
        Schema::dropIfExists('material_issues');
        Schema::dropIfExists('stock_batches');
        Schema::dropIfExists('warehouse_locations');
    }
};
