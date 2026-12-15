<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_invoices', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('document_number', 50)->unique();

            $table->foreignId('marketplace_order_id')
                ->unique()->constrained()->restrictOnDelete();

            $table->foreignId('payment_attempt_id')
                ->unique()
                ->constrained('marketplace_payment_attempts')
                ->restrictOnDelete();

            $table->foreignId('customer_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('issued_by')
                ->constrained('users')->restrictOnDelete();

            $table->string('customer_number', 30);
            $table->string('order_public_id', 26);
            $table->string('provider', 40);
            $table->char('currency', 3);
            $table->unsignedTinyInteger('currency_decimals');
            $table->unsignedBigInteger('total_minor');
            $table->dateTime('paid_at');
            $table->dateTime('issued_at');

            $table->index(['customer_id', 'issued_at']);
        });

        Schema::create('marketplace_invoice_lines', function (Blueprint $table) {
            $table->id();

            $table->foreignId('marketplace_invoice_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('marketplace_order_line_id')
                ->unique()->constrained()->restrictOnDelete();

            $table->string('sku', 80);
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price_minor');
            $table->unsignedBigInteger('total_minor');
        });

        Schema::create('marketplace_credit_notes', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('document_number', 50)->unique();

            $table->foreignId('marketplace_invoice_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('marketplace_return_id')
                ->unique()->constrained()->restrictOnDelete();

            $table->foreignId('marketplace_invoice_line_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('issued_by')
                ->constrained('users')->restrictOnDelete();

            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->dateTime('refunded_at');
            $table->dateTime('issued_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_credit_notes');
        Schema::dropIfExists('marketplace_invoice_lines');
        Schema::dropIfExists('marketplace_invoices');
    }
};