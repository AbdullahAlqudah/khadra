<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_order_responses', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('purchase_order_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('actor_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('status', 30);
            $table->text('notes')->nullable();
            $table->string('tracking_reference', 100)->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['purchase_order_id', 'id'],
                'supplier_order_response_history_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_order_responses');
    }
};