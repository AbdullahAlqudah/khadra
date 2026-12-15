<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transfer_records', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('marketplace_order_id')
                ->constrained('marketplace_orders')
                ->restrictOnDelete();

            $table->string('provider', 30);
            $table->string('receiving_account_id', 100);
            $table->string('reference', 100);
            $table->char('reference_fingerprint', 64)->unique();

            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);

            $table->string('status', 30)->default('submitted');

            $table->string('statement_reference', 191)->nullable();
            $table->char('statement_fingerprint', 64)->nullable()->unique();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('review_notes', 1000)->nullable();

            $table->timestamp('submitted_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('reconciled_at')->nullable();

            $table->timestamps();

            $table->index(
                ['marketplace_order_id', 'status'],
                'transfer_order_status_idx'
            );

            $table->index(
                ['status', 'submitted_at'],
                'transfer_review_queue_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transfer_records');
    }
};