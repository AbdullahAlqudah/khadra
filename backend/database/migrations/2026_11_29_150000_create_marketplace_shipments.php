<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketplace_orders', function (Blueprint $table) {
            $table->text('delivery_destination')->nullable();
        });
        Schema::create('marketplace_shipments', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('marketplace_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('partner_activity_id')->constrained()->restrictOnDelete();
            $table->foreignId('dispatched_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('carrier', 100);
            $table->string('tracking_code', 100);
            $table->dateTime('dispatched_at');
            $table->dateTime('delivered_at')->nullable();
            $table->unique(['marketplace_order_id', 'partner_activity_id'], 'uq_marketplace_order_seller_shipment');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_shipments');
        Schema::table('marketplace_orders', fn (Blueprint $table) => $table->dropColumn('delivery_destination'));
    }
};
