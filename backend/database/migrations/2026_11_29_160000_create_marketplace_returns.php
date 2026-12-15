<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_returns', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('marketplace_order_line_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('payment_attempt_id')->nullable()->constrained('marketplace_payment_attempts')->restrictOnDelete();
            $table->string('request_key', 80);
            $table->unsignedSmallInteger('quantity');
            $table->string('reason', 1000);
            $table->string('decision_note', 1000)->nullable();
            $table->string('status', 20)->default('requested');
            $table->unsignedBigInteger('refund_minor')->nullable();
            $table->char('currency', 3)->nullable();
            $table->boolean('restocked')->default(false);
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['marketplace_order_line_id', 'request_key'], 'uq_marketplace_return_request');
        });
        DB::statement('ALTER TABLE marketplace_returns ADD CONSTRAINT chk_marketplace_return_qty CHECK (quantity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_returns');
    }
};
