<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_journal_accounts', function (Blueprint $table) {
            $table->string('code', 30)->primary();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->string('type', 20);
        });
        DB::table('marketplace_journal_accounts')->insert([
            ['code' => 'sandbox_clearing', 'name_ar' => 'تصفية تجريبية', 'name_en' => 'Sandbox clearing', 'type' => 'asset'],
            ['code' => 'unsettled_proceeds', 'name_ar' => 'حصيلة غير مسوّاة', 'name_en' => 'Unsettled proceeds', 'type' => 'liability'],
            ['code' => 'seller_payable', 'name_ar' => 'مستحقات البائع', 'name_en' => 'Seller payable', 'type' => 'liability'],
            ['code' => 'commission_income', 'name_ar' => 'إيراد العمولة', 'name_en' => 'Commission income', 'type' => 'revenue'],
        ]);
        Schema::create('marketplace_journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketplace_order_id')->constrained()->restrictOnDelete();
            $table->string('source_type', 20);
            $table->ulid('source_public_id');
            $table->char('currency', 3);
            $table->dateTime('occurred_at');
            $table->dateTime('posted_at');
            $table->unique(['source_type', 'source_public_id'], 'uq_marketplace_journal_source');
        });
        Schema::create('marketplace_journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_id')->constrained('marketplace_journal_entries')->restrictOnDelete();
            $table->string('account_code', 30);
            $table->foreign('account_code')->references('code')->on('marketplace_journal_accounts')->restrictOnDelete();
            $table->unsignedBigInteger('debit_minor')->default(0);
            $table->unsignedBigInteger('credit_minor')->default(0);
            $table->unique(['entry_id', 'account_code'], 'uq_marketplace_journal_line_account');
        });
        DB::statement('ALTER TABLE marketplace_journal_lines ADD CONSTRAINT chk_marketplace_journal_line_side
            CHECK ((debit_minor > 0 AND credit_minor = 0) OR (credit_minor > 0 AND debit_minor = 0))');
    }

    public function down(): void
    {
        foreach (['marketplace_journal_lines', 'marketplace_journal_entries', 'marketplace_journal_accounts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
