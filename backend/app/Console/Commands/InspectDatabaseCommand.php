<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class InspectDatabaseCommand extends Command
{
    protected $signature = 'khadra:inspect-database';

    protected $description =
    'Inspect KHADRA database constraints and referential integrity';

    private int $passed = 0;

    private int $failed = 0;

    private array $issues = [];

    /*
    |--------------------------------------------------------------------------
    | Command Execution
    |--------------------------------------------------------------------------
    */

    public function handle(): int
    {
        $this->newLine();

        $this->info('KHADRA - Database Inspector');

        $this->line(str_repeat('=', 60));

        try {
            $database = DB::connection()->getDatabaseName();

            $this->line("Database: {$database}");

            $tables = $this->getTables($database);

            $constraints = $this->getConstraintSummary(
                $database
            );

            $foreignKeys = $this->getForeignKeys(
                $database
            );

            $this->displayDatabaseSummary(
                $tables,
                $constraints
            );

            if (empty($tables)) {
                $this->error('No database tables found.');

                return self::FAILURE;
            }

            $this->inspectForeignKeyChecks();

            $this->inspectTables($tables);

            $this->inspectForeignKeys($foreignKeys);

            $this->displayResults();

            return $this->failed === 0
                ? self::SUCCESS
                : self::FAILURE;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Database Metadata
    |--------------------------------------------------------------------------
    */

    private function getTables(string $database): array
    {
        return DB::select(
            "
            SELECT
                TABLE_NAME AS table_name,
                ENGINE AS engine
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = ?
                AND TABLE_TYPE = 'BASE TABLE'
            ORDER BY TABLE_NAME
            ",
            [$database]
        );
    }

    private function getConstraintSummary(
        string $database
    ): array {
        return DB::select(
            "
            SELECT
                CONSTRAINT_TYPE AS constraint_type,
                COUNT(*) AS total
            FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = ?
            GROUP BY CONSTRAINT_TYPE
            ORDER BY CONSTRAINT_TYPE
            ",
            [$database]
        );
    }

    private function getForeignKeys(
        string $database
    ): array {
        return DB::select(
            "
            SELECT
                CONSTRAINT_NAME AS constraint_name,
                TABLE_NAME AS table_name,
                COLUMN_NAME AS column_name,
                REFERENCED_TABLE_SCHEMA AS referenced_schema,
                REFERENCED_TABLE_NAME AS referenced_table,
                REFERENCED_COLUMN_NAME AS referenced_column,
                ORDINAL_POSITION AS ordinal_position
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = ?
                AND REFERENCED_TABLE_NAME IS NOT NULL
            ORDER BY
                TABLE_NAME,
                CONSTRAINT_NAME,
                ORDINAL_POSITION
            ",
            [$database]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Database Summary
    |--------------------------------------------------------------------------
    */

    private function displayDatabaseSummary(
        array $tables,
        array $constraints
    ): void {
        $this->newLine();

        $this->info('Database Summary');

        $this->line(
            'Total Tables: ' . count($tables)
        );

        $rows = [];

        $total = 0;

        foreach ($constraints as $constraint) {
            $count = (int) $constraint->total;

            $rows[] = [
                $constraint->constraint_type,
                $count,
            ];

            $total += $count;
        }

        $this->table(
            ['Constraint Type', 'Count'],
            $rows
        );

        $this->line(
            'Total Constraints: ' . $total
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Foreign Key Configuration
    |--------------------------------------------------------------------------
    */

    private function inspectForeignKeyChecks(): void
    {
        $result = DB::selectOne(
            'SELECT @@SESSION.foreign_key_checks AS enabled'
        );

        if ((int) $result->enabled !== 1) {
            $this->recordFailure(
                'Database',
                'Foreign Key Checks',
                'Foreign key checks are disabled.'
            );

            return;
        }

        $this->passed++;

        $this->info(
            'Foreign Key Checks: ENABLED'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Table Inspection
    |--------------------------------------------------------------------------
    */

    private function inspectTables(array $tables): void
    {
        $this->newLine();

        $this->info('Inspecting database tables...');

        foreach ($tables as $table) {
            $this->inspectStorageEngine(
                $table->table_name,
                $table->engine
            );

            $this->inspectPrimaryKey(
                $table->table_name
            );
        }
    }

    private function inspectStorageEngine(
        string $table,
        ?string $engine
    ): void {
        if (strtolower((string) $engine) !== 'innodb') {
            $this->recordFailure(
                $table,
                'Storage Engine',
                "Expected InnoDB, found {$engine}."
            );

            return;
        }

        $this->passed++;
    }

    private function inspectPrimaryKey(
        string $table
    ): void {
        $result = DB::selectOne(
            "
            SELECT COUNT(*) AS total
            FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = ?
                AND CONSTRAINT_TYPE = 'PRIMARY KEY'
            ",
            [$table]
        );

        if ((int) $result->total !== 1) {
            $this->recordFailure(
                $table,
                'Primary Key',
                'Expected exactly one primary key constraint.'
            );

            return;
        }

        $this->passed++;
    }

    /*
    |--------------------------------------------------------------------------
    | Foreign Key Inspection
    |--------------------------------------------------------------------------
    */

    private function inspectForeignKeys(
        array $foreignKeys
    ): void {
        $this->newLine();

        $this->info('Inspecting foreign keys...');

        $groups = [];

        foreach ($foreignKeys as $foreignKey) {
            $key = $foreignKey->table_name
                . ':'
                . $foreignKey->constraint_name;

            $groups[$key][] = $foreignKey;
        }

        $this->line(
            'Foreign Key Constraints: ' . count($groups)
        );

        $progress = $this->output->createProgressBar(
            count($groups)
        );

        $progress->start();

        foreach ($groups as $columns) {
            try {
                $this->inspectForeignKey($columns);
            } catch (Throwable $exception) {
                $this->recordFailure(
                    $columns[0]->table_name,
                    $columns[0]->constraint_name,
                    $exception->getMessage()
                );
            }

            $progress->advance();
        }

        $progress->finish();

        $this->newLine(2);
    }

    private function inspectForeignKey(
        array $columns
    ): void {
        $foreignKey = $columns[0];

        $childTable = $this->quoteIdentifier(
            $foreignKey->table_name
        );

        $parentSchema = $this->quoteIdentifier(
            $foreignKey->referenced_schema
        );

        $parentTable = $this->quoteIdentifier(
            $foreignKey->referenced_table
        );

        $joinConditions = [];

        $notNullConditions = [];

        foreach ($columns as $column) {
            $childColumn = $this->quoteIdentifier(
                $column->column_name
            );

            $parentColumn = $this->quoteIdentifier(
                $column->referenced_column
            );

            $joinConditions[] =
                "parent.{$parentColumn} = child.{$childColumn}";

            $notNullConditions[] =
                "child.{$childColumn} IS NOT NULL";
        }

        $join = implode(
            ' AND ',
            $joinConditions
        );

        $notNull = implode(
            ' AND ',
            $notNullConditions
        );

        $result = DB::selectOne(
            "
            SELECT COUNT(*) AS total
            FROM {$childTable} AS child
            WHERE {$notNull}
                AND NOT EXISTS (
                    SELECT 1
                    FROM {$parentSchema}.{$parentTable} AS parent
                    WHERE {$join}
                )
            "
        );

        $orphans = (int) $result->total;

        if ($orphans > 0) {
            $this->recordFailure(
                $foreignKey->table_name,
                $foreignKey->constraint_name,
                "Found {$orphans} orphan records."
            );

            return;
        }

        $this->passed++;
    }

    /*
    |--------------------------------------------------------------------------
    | SQL Identifier Protection
    |--------------------------------------------------------------------------
    */

    private function quoteIdentifier(
        string $identifier
    ): string {
        return '`'
            . str_replace('`', '``', $identifier)
            . '`';
    }

    /*
    |--------------------------------------------------------------------------
    | Failure Reporting
    |--------------------------------------------------------------------------
    */

    private function recordFailure(
        string $table,
        string $check,
        string $details
    ): void {
        $this->failed++;

        $this->issues[] = [
            $table,
            $check,
            $details,
        ];
    }

    private function displayResults(): void
    {
        $this->newLine();

        if (!empty($this->issues)) {
            $this->table(
                ['Table', 'Check', 'Details'],
                $this->issues
            );
        }

        $this->info('Inspection Summary');

        $this->line(
            'Total Checks: '
                . ($this->passed + $this->failed)
        );

        $this->info(
            'Passed: ' . $this->passed
        );

        $this->line(
            'Failed: ' . $this->failed
        );

        if ($this->failed === 0) {
            $this->info(
                'All executed database integrity checks passed.'
            );

            return;
        }

        $this->error(
            'Database integrity inspection failed.'
        );
    }
}
