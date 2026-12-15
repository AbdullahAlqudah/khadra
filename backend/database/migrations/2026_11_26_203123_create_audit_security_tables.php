<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('actor_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('organization_id')
                ->nullable()
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->string('module', 100)->index();

            $table->string('action', 100)->index();

            $table->string('subject_type', 100)->nullable();

            $table->unsignedBigInteger('subject_id')->nullable();

            $table->json('old_values')->nullable();

            $table->json('new_values')->nullable();

            $table->json('metadata')->nullable();

            $table->string('ip_address', 45)->nullable();

            $table->text('user_agent')->nullable();

            $table->string('request_id', 100)->nullable()->index();

            $table->dateTime('created_at')->useCurrent()->index();

            $table->index(['subject_type', 'subject_id']);

            $table->index(['actor_user_id', 'created_at']);
        });

        Schema::create('security_events', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('event_type', 100)->index();

            $table->string('severity', 20)
                ->default('info')
                ->index();

            $table->string('outcome', 30)->nullable();

            $table->string('ip_address', 45)->nullable();

            $table->text('user_agent')->nullable();

            $table->string('request_id', 100)->nullable();

            $table->json('metadata')->nullable();

            $table->foreignId('resolved_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('resolved_at')->nullable();

            $table->text('resolution_notes')->nullable();

            $table->dateTime('created_at')->useCurrent()->index();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_events');
        Schema::dropIfExists('audit_logs');
    }
};