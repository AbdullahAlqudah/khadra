<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();

            $table->string('sequence_key', 150)->unique();

            $table->string('document_type', 50)->index();

            $table->foreignId('organization_id')
                ->nullable()
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->string('period_key', 20)
                ->default('global');

            $table->string('prefix', 50);

            $table->unsignedBigInteger('last_number')
                ->default(0);

            $table->unsignedSmallInteger('padding')
                ->default(6);

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();

            $table->char('key_hash', 64);

            $table->string('scope', 150);

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->char('request_hash', 64);

            $table->string('status', 30)
                ->default('processing')
                ->index();

            $table->unsignedSmallInteger('response_status')
                ->nullable();

            $table->longText('response_body')->nullable();

            $table->string('resource_type', 100)->nullable();

            $table->unsignedBigInteger('resource_id')->nullable();

            $table->dateTime('locked_until')->nullable();

            $table->dateTime('completed_at')->nullable();

            $table->dateTime('expires_at')->index();

            $table->timestamps();

            $table->unique(
                ['scope', 'key_hash'],
                'idempotency_scope_key_unique'
            );
        });

        Schema::create('outbox_events', function (Blueprint $table) {
            $table->id();

            $table->ulid('event_id')->unique();

            $table->string('event_type', 150)->index();

            $table->unsignedSmallInteger('event_version')
                ->default(1);

            $table->string('aggregate_type', 100);

            $table->unsignedBigInteger('aggregate_id');

            $table->json('payload');

            $table->json('headers')->nullable();

            $table->string('status', 30)
                ->default('pending')
                ->index();

            $table->unsignedInteger('attempts')->default(0);

            $table->dateTime('occurred_at')->useCurrent();

            $table->dateTime('available_at')->useCurrent();

            $table->dateTime('locked_until')->nullable();

            $table->string('lock_token', 100)->nullable();

            $table->dateTime('published_at')->nullable();

            $table->text('last_error')->nullable();

            $table->timestamps();

            $table->index(
                ['status', 'available_at'],
                'outbox_pending_lookup'
            );

            $table->index(
                ['aggregate_type', 'aggregate_id'],
                'outbox_aggregate_lookup'
            );
        });

        DB::statement("
            ALTER TABLE document_sequences
            ADD CONSTRAINT chk_document_sequence_padding
            CHECK (padding BETWEEN 1 AND 20)
        ");

        DB::statement("
            ALTER TABLE idempotency_keys
            ADD CONSTRAINT chk_idempotency_response_status
            CHECK (
                response_status IS NULL
                OR response_status BETWEEN 100 AND 599
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_events');
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('document_sequences');
    }
};