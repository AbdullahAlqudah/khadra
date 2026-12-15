<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'stock_batch_allocations',
            function (Blueprint $table) {
                $table->id();

                $table->unsignedBigInteger(
                    'stock_reservation_id'
                );

                $table->unsignedBigInteger(
                    'stock_batch_id'
                );

                $table->unsignedBigInteger(
                    'quantity_milli'
                );

                $table->enum('status', [
                    'held',
                    'consumed',
                    'released',
                    'expired',
                ])->default('held');

                $table->timestamp('resolved_at')
                    ->nullable();

                $table->timestamps();

                $table->foreign(
                    'stock_reservation_id',
                    'sba_reservation_fk'
                )->references('id')
                    ->on('stock_reservations')
                    ->restrictOnDelete();

                $table->foreign(
                    'stock_batch_id',
                    'sba_batch_fk'
                )->references('id')
                    ->on('stock_batches')
                    ->restrictOnDelete();

                $table->unique([
                    'stock_reservation_id',
                    'stock_batch_id',
                ], 'sba_reservation_batch_uq');

                $table->index([
                    'stock_batch_id',
                    'status',
                ], 'sba_batch_status_idx');
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'stock_batch_allocations'
        );
    }
};