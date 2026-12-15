<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('marketplace_order_id')->constrained()->restrictOnDelete();
            $table->string('provider', 24);
            $table->string('status', 20)->default('pending');
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->dateTime('captured_at')->nullable();
            $table->timestamps();
            $table->index(['marketplace_order_id', 'status'], 'idx_marketplace_payment_order_status');
        });
        Schema::create('marketplace_payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_attempt_id')->constrained('marketplace_payment_attempts')->restrictOnDelete();
            $table->string('provider', 24);
            $table->string('provider_event_id', 80);
            $table->char('payload_digest', 64);
            $table->string('outcome', 20);
            $table->dateTime('received_at');
            $table->unique(['provider', 'provider_event_id'], 'uq_marketplace_payment_provider_event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_payment_events');
        Schema::dropIfExists('marketplace_payment_attempts');
    }
};
