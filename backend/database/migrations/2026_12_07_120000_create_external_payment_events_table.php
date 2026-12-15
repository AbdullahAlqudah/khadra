<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_payment_events', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->string('provider', 30);
            $table->string('provider_event_id', 191);
            $table->string('event_type', 100);
            $table->string('provider_object_id', 191)->nullable();

            $table->boolean('live_mode')->default(false);
            $table->char('payload_digest', 64);

            $table->string('status', 30)->default('received');
            $table->string('error_code', 80)->nullable();

            $table->timestamp('received_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('processed_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['provider', 'live_mode', 'provider_event_id'],
                'external_payment_event_unique'
            );

            $table->index(
                ['status', 'received_at'],
                'external_payment_event_queue'
            );

            $table->index(
                ['provider', 'provider_object_id'],
                'external_payment_object_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_payment_events');
    }
};