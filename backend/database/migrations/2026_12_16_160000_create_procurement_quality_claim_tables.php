<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('procurement_quality_claims')) {
            Schema::create('procurement_quality_claims', function (Blueprint $table) {
                $table->id();
                $table->ulid('public_id')->unique();

                $table->foreignId('goods_receipt_line_id')
                    ->unique()->constrained()->restrictOnDelete();

                $table->unsignedBigInteger('quantity_milli');
                $table->string('status', 30)->default('open')->index();

                $table->foreignId('opened_by')
                    ->constrained('users')->restrictOnDelete();

                $table->text('opened_notes');

                $table->foreignId('responded_by')
                    ->nullable()->constrained('users')->restrictOnDelete();

                $table->string('supplier_decision', 30)->nullable();
                $table->text('supplier_notes')->nullable();
                $table->timestamp('responded_at')->nullable();

                $table->foreignId('reviewed_by')
                    ->nullable()->constrained('users')->restrictOnDelete();

                $table->string('resolution', 40)->nullable();
                $table->string('return_reference', 150)->nullable();
                $table->text('resolution_notes')->nullable();
                $table->timestamp('closed_at')->nullable();

                $table->timestamps();
            });
        }

        if (!Schema::hasTable('procurement_quality_claim_events')) {
            Schema::create('procurement_quality_claim_events', function (Blueprint $table) {
                $table->id();

                $table->foreignId('claim_id')
                    ->constrained('procurement_quality_claims')->restrictOnDelete();

                $table->foreignId('actor_user_id')
                    ->constrained('users')->restrictOnDelete();

                $table->string('event_type', 30);
                $table->string('status', 30);
                $table->text('notes')->nullable();
                $table->timestamp('created_at');

                $table->unique(
                    ['claim_id', 'event_type'],
                    'proc_quality_claim_unique_event'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('procurement_quality_claim_events');
        Schema::dropIfExists('procurement_quality_claims');
    }
};
