<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_transfer_records', function (Blueprint $table) {
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->restrictOnDelete();

            $table->timestamp('customer_binding_verified_at')
                ->nullable();

            $table->index(
                ['customer_id', 'status'],
                'transfer_customer_status_idx'
            );
        });
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'Financial ownership history must not be removed automatically.'
        );
    }
};