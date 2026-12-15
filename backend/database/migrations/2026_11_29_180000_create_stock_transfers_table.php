<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('organization_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('source_balance_id')
                ->constrained('stock_balances')->restrictOnDelete();

            $table->foreignId('destination_balance_id')
                ->constrained('stock_balances')->restrictOnDelete();

            $table->unsignedBigInteger('quantity_milli');

            $table->string('request_key', 36);

            $table->foreignId('actor_user_id')
                ->constrained('users')->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['organization_id', 'request_key'],
                'stock_transfer_org_request_unique'
            );

            $table->index(
                ['organization_id', 'created_at'],
                'stock_transfer_org_date_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfers');
    }
};
