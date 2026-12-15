<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_ledger_accounts', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('currency_id')
                ->constrained('currencies')
                ->restrictOnDelete();

            $table->string('mode', 20);
            $table->string('status', 20)->default('active');
            $table->unsignedBigInteger('balance_minor')->default(0);

            $table->timestamps();

            $table->unique(
                ['user_id', 'currency_id', 'mode'],
                'wallet_owner_currency_mode_unique'
            );
        });

        Schema::create('wallet_ledger_transactions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('operation_key', 100)->unique();
            $table->char('request_digest', 64);

            $table->foreignId('currency_id')
                ->constrained('currencies')
                ->restrictOnDelete();

            $table->string('mode', 20);
            $table->unsignedBigInteger('amount_minor');
            $table->string('source_type', 50);
            $table->string('source_reference', 100);
            $table->timestamp('posted_at');

            $table->index(
                ['source_type', 'source_reference'],
                'wallet_transaction_source_idx'
            );
        });

        Schema::create('wallet_ledger_entries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('transaction_id')
                ->constrained('wallet_ledger_transactions')
                ->restrictOnDelete();

            $table->foreignId('account_id')
                ->constrained('wallet_ledger_accounts')
                ->restrictOnDelete();

            $table->string('direction', 10);
            $table->unsignedBigInteger('amount_minor');
            $table->unsignedBigInteger('balance_after_minor');
            $table->timestamp('created_at');

            $table->unique(
                ['transaction_id', 'direction'],
                'wallet_entry_direction_unique'
            );

            $table->index(
                ['account_id', 'id'],
                'wallet_account_history_idx'
            );
        });
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'Wallet accounting history must not be deleted automatically.'
        );
    }
};