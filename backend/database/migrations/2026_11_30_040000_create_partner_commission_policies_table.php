<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_commission_policies', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('partner_id')
                ->unique()->constrained()->restrictOnDelete();

            $table->unsignedSmallInteger('custom_commission_bps')->nullable();

            $table->timestamp('founding_started_at')->nullable();
            $table->timestamp('founding_expires_at')->nullable();
            $table->timestamp('founding_revoked_at')->nullable();

            $table->foreignId('updated_by')
                ->constrained('users')->restrictOnDelete();

            $table->timestamps();
        });

        Schema::create('partner_commission_policy_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('partner_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('actor_user_id')
                ->constrained('users')->restrictOnDelete();

            $table->string('event_type', 40);
            $table->json('previous_state')->nullable();
            $table->json('new_state');
            $table->string('reason', 500);
            $table->timestamp('created_at');

            $table->index(['partner_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_commission_policy_events');
        Schema::dropIfExists('partner_commission_policies');
    }
};