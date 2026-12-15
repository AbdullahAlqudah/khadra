<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transfer_reviews', function (Blueprint $table) {
            $table->id();

            $table->foreignId('transfer_id')
                ->constrained('payment_transfer_records')
                ->restrictOnDelete();

            $table->foreignId('actor_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('previous_status', 30);
            $table->string('next_status', 30);
            $table->string('notes', 1000);

            $table->char('statement_fingerprint', 64)
                ->nullable();

            $table->timestamp('created_at');

            $table->index(
                ['transfer_id', 'created_at'],
                'transfer_review_history_idx'
            );
        });
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'Financial audit history must not be removed automatically.'
        );
    }
};