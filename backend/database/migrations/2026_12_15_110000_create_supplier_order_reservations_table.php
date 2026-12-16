<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_order_reservations', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('purchase_order_line_id')
                ->unique()
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('supplier_product_id')
                ->constrained()
                ->restrictOnDelete();

            $table->unsignedBigInteger('quantity_milli');

            $table->string('status', 20)->default('reserved');

            $table->timestamp('reserved_at');
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('released_at')->nullable();

            $table->timestamps();

            $table->index(
                ['supplier_product_id', 'status'],
                'supplier_reservations_product_status_idx'
            );
        });

        DB::statement("
            ALTER TABLE supplier_order_reservations
            ADD CONSTRAINT chk_supplier_reservation_quantity
            CHECK (quantity_milli > 0)
        ");

        DB::statement("
            ALTER TABLE supplier_order_reservations
            ADD CONSTRAINT chk_supplier_reservation_status
            CHECK (status IN ('reserved', 'dispatched', 'released'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_order_reservations');
    }
};