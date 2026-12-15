<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketplace_shipments', function (Blueprint $table) {
            $table->dateTime('return_deadline')->nullable();
            $table->unsignedSmallInteger('commission_bps')->nullable();
        });
        Schema::create('marketplace_settlements', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('marketplace_shipment_id')->unique('uq_marketplace_settlement_shipment')
                ->constrained()->restrictOnDelete();
            $table->foreignId('payment_attempt_id')->constrained('marketplace_payment_attempts')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->char('currency', 3);
            $table->unsignedTinyInteger('currency_decimals');
            $table->unsignedSmallInteger('commission_bps');
            $table->unsignedBigInteger('gross_minor');
            $table->unsignedBigInteger('refund_minor');
            $table->unsignedBigInteger('commission_minor');
            $table->unsignedBigInteger('net_minor');
            $table->dateTime('recorded_at');
        });
        DB::statement('ALTER TABLE marketplace_settlements ADD CONSTRAINT chk_marketplace_settlement_total
            CHECK (gross_minor = refund_minor + commission_minor + net_minor AND commission_bps <= 10000)');
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_settlements');
        Schema::table('marketplace_shipments', fn (Blueprint $table) => $table->dropColumn(['return_deadline', 'commission_bps']));
    }
};
