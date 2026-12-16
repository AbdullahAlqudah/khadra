<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->foreignId('supplier_product_id')
                ->nullable()
                ->constrained('supplier_products')
                ->restrictOnDelete();

            $table->string('supplier_unit', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_product_id');
            $table->dropColumn('supplier_unit');
        });
    }
};