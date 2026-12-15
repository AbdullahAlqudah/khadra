<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'quality_inspections',
            'quality_corrective_actions',
            'product_warranties',
            'warranty_claims',
            'crm_interactions',
            'support_tickets',
            'support_ticket_messages',
            'customer_feedback',
        ] as $table) {
            if (Schema::hasTable($table)) {
                throw new RuntimeException("Unexpected existing table: {$table}");
            }
        }

        Schema::create('quality_inspections', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('inspector_user_id')
                ->constrained('users')->restrictOnDelete();
            $table->string('inspection_type', 40);
            $table->string('subject', 200);
            $table->text('findings')->nullable();
            $table->unsignedTinyInteger('score')->nullable();
            $table->string('status', 30)->default('scheduled');
            $table->dateTime('scheduled_at');
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('quality_corrective_actions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('quality_inspection_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('assigned_to')
                ->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()
                ->constrained('users')->restrictOnDelete();
            $table->text('description');
            $table->text('resolution')->nullable();
            $table->date('due_on');
            $table->string('status', 30)->default('open');
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('product_warranties', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('marketplace_order_line_id')
                ->unique()->constrained()->restrictOnDelete();
            $table->foreignId('issued_by')
                ->constrained('users')->restrictOnDelete();
            $table->text('terms');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 30)->default('active');
            $table->timestamps();
        });

        Schema::create('warranty_claims', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_warranty_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('user_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('decided_by')->nullable()
                ->constrained('users')->restrictOnDelete();
            $table->text('description');
            $table->text('decision_note')->nullable();
            $table->string('status', 30)->default('submitted');
            $table->string('request_key', 80);
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'request_key']);
        });

        Schema::create('crm_interactions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('customer_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('actor_user_id')
                ->constrained('users')->restrictOnDelete();
            $table->string('channel', 30);
            $table->string('subject', 200);
            $table->text('notes');
            $table->dateTime('follow_up_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->string('status', 30)->default('open');
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('assigned_to')->nullable()
                ->constrained('users')->restrictOnDelete();
            $table->string('category', 40);
            $table->string('subject', 200);
            $table->string('priority', 20)->default('normal');
            $table->string('status', 30)->default('open');
            $table->string('request_key', 80);
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'request_key']);
            $table->index(['status', 'priority']);
        });

        Schema::create('support_ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('sender_user_id')
                ->constrained('users')->restrictOnDelete();
            $table->text('message');
            $table->boolean('is_internal')->default(false);
            $table->dateTime('created_at');
        });

        Schema::create('customer_feedback', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('marketplace_order_id')
                ->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->string('status', 30)->default('pending');
            $table->foreignId('moderated_by')->nullable()
                ->constrained('users')->restrictOnDelete();
            $table->text('moderation_note')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'marketplace_order_id']);
        });
    }

    public function down(): void
    {
        foreach ([
            'customer_feedback',
            'support_ticket_messages',
            'support_tickets',
            'crm_interactions',
            'warranty_claims',
            'product_warranties',
            'quality_corrective_actions',
            'quality_inspections',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};