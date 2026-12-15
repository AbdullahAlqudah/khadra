<?php

namespace App\Modules\Commerce\Services;

use Illuminate\Support\Facades\DB;

final class CommerceIntegrityAudit
{
    public function inspect(): array
    {
        $schema = DB::connection()->getSchemaBuilder();

        $tables = [
            'marketplace_orders',
            'marketplace_shipments',
            'seller_listings',
        ];

        $report = [
            'tables' => [],
            'violations' => [],
            'skipped' => [],
        ];

        foreach ($tables as $table) {
            if (!$schema->hasTable($table)) {
                $report['violations'][] = [
                    'type' => 'missing_table',
                    'table' => $table,
                ];

                continue;
            }

            $report['tables'][$table] = [
                'records' => DB::table($table)->count(),
                'columns' => $schema->getColumnListing($table),
            ];
        }

        $this->duplicates(
            $report,
            'marketplace_orders',
            ['public_id']
        );

        $this->duplicates(
            $report,
            'marketplace_shipments',
            ['public_id']
        );

        $this->duplicates(
            $report,
            'seller_listings',
            ['public_id']
        );

        $this->orphans(
            $report,
            'marketplace_shipments',
            'marketplace_order_id',
            'marketplace_orders'
        );

        return $report;
    }

    private function duplicates(
        array &$report,
        string $table,
        array $columns
    ): void {
        $schema = DB::connection()->getSchemaBuilder();

        if (
            !$schema->hasTable($table)
            || !$schema->hasColumns($table, $columns)
        ) {
            $report['skipped'][] = [
                'check' => 'duplicates',
                'table' => $table,
                'columns' => $columns,
            ];

            return;
        }

        $groups = DB::table($table)
            ->select($columns)
            ->selectRaw('COUNT(*) AS duplicate_count')
            ->groupBy(...$columns)
            ->havingRaw('COUNT(*) > 1');

        $count = DB::query()
            ->fromSub($groups, 'duplicate_groups')
            ->count();

        if ($count > 0) {
            $report['violations'][] = [
                'type' => 'duplicate_identity',
                'table' => $table,
                'columns' => $columns,
                'count' => $count,
            ];
        }
    }

    private function orphans(
        array &$report,
        string $child,
        string $foreignKey,
        string $parent
    ): void {
        $schema = DB::connection()->getSchemaBuilder();

        if (
            !$schema->hasTable($child)
            || !$schema->hasTable($parent)
            || !$schema->hasColumn($child, $foreignKey)
            || !$schema->hasColumn($parent, 'id')
        ) {
            $report['skipped'][] = [
                'check' => 'orphans',
                'table' => $child,
                'column' => $foreignKey,
            ];

            return;
        }

        $count = DB::table("$child as child")
            ->leftJoin(
                "$parent as parent",
                'parent.id',
                '=',
                "child.$foreignKey"
            )
            ->whereNotNull("child.$foreignKey")
            ->whereNull('parent.id')
            ->count();

        if ($count > 0) {
            $report['violations'][] = [
                'type' => 'orphan_record',
                'table' => $child,
                'column' => $foreignKey,
                'count' => $count,
            ];
        }
    }
}