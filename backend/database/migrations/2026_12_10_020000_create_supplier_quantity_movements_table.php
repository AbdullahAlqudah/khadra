<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_quantity_movements', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('supplier_product_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('actor_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->decimal('previous_quantity', 18, 3);
            $table->decimal('new_quantity', 18, 3);
            $table->decimal('quantity_change', 18, 3);

            $table->string('movement_type', 30);
            $table->string('unit', 40);

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['supplier_product_id', 'created_at'],
                'supplier_quantity_product_date_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_quantity_movements');
    }
};