<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('purchase_orders', 'supplier_activity_id')) {
            return;
        }

        $tables = ['purchase_orders', 'purchase_order_lines', 'goods_receipts', 'goods_receipt_lines'];
        foreach ($tables as $table) {
            if (!Schema::hasTable($table) || Schema::hasTable('procurement_preview_'.$table)) {
                throw new RuntimeException('The procurement preview tables require manual review before migration.');
            }
        }
        DB::statement('RENAME TABLE '.implode(', ', array_map(
            fn (string $table): string => $table.' TO procurement_preview_'.$table, $tables
        )));
    }

    public function down(): void
    {
        // Leave the historical copy intact, including any existing stock history references.
    }
};
