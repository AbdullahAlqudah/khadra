<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procurement_payables', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('purchase_order_id')
                ->unique()
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('organization_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('supplier_profile_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('currency_id')
                ->constrained()
                ->restrictOnDelete();

            $table->unsignedBigInteger('accepted_amount_minor')
                ->default(0);

            $table->unsignedBigInteger('paid_amount_minor')
                ->default(0);

            $table->unsignedBigInteger('outstanding_amount_minor')
                ->default(0);

            $table->string('status', 30)->default('unpaid');

            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->index(['supplier_profile_id', 'status']);
        });

        Schema::create('procurement_payment_records', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('procurement_payable_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('submitted_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedBigInteger('amount_minor');

            $table->string('payment_channel', 30);
            $table->string('status', 30)->default('pending_review');

            $table->string('request_key', 80);
            $table->string('external_reference', 150)->nullable();

            $table->text('notes')->nullable();
            $table->text('review_notes')->nullable();

            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['procurement_payable_id', 'request_key'],
                'procurement_payment_request_unique'
            );

            $table->index(['procurement_payable_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procurement_payment_records');
        Schema::dropIfExists('procurement_payables');
    }
};