<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphOneOrMany;
use Illuminate\Support\Facades\File;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use Throwable;

class InspectRelationshipsCommand extends Command
{
    protected $signature = 'khadra:inspect-relationships
                            {--verbose-results : Display successful relationships}';

    protected $description =
    'Inspect KHADRA Eloquent relationships and database mappings';

    private int $models = 0;

    private int $passed = 0;

    private int $failed = 0;

    private int $deferred = 0;

    private array $results = [];

    /*
    |--------------------------------------------------------------------------
    | Command Execution
    |--------------------------------------------------------------------------
    */

    public function handle(): int
    {
        $this->newLine();

        $this->info('KHADRA - Relationship Inspector');

        $this->line(str_repeat('=', 60));

        foreach ($this->discoverModels() as $class) {
            try {
                $reflection = new ReflectionClass($class);

                if (
                    $reflection->isAbstract()
                    || !$reflection->isSubclassOf(Model::class)
                ) {
                    continue;
                }

                $model = $reflection->newInstance();

                $this->models++;

                $this->inspectModel(
                    $model,
                    $reflection
                );
            } catch (Throwable $exception) {
                $this->recordFailure(
                    $class,
                    '-',
                    $exception->getMessage()
                );
            }
        }

        if (!empty($this->results)) {
            $this->table(
                ['Model', 'Relationship', 'Status', 'Details'],
                $this->results
            );
        }

        $this->newLine();

        $this->info('Inspection Summary');

        $this->line(
            'Models Inspected: ' . $this->models
        );

        $this->line(
            'Total Checks: ' .
                ($this->passed + $this->failed + $this->deferred)
        );

        $this->info(
            'Passed: ' . $this->passed
        );

        $this->line(
            'Deferred: ' . $this->deferred
        );

        $this->line(
            'Failed: ' . $this->failed
        );

        if ($this->failed > 0) {
            $this->error(
                'Relationship inspection failed.'
            );

            return self::FAILURE;
        }

        if ($this->models === 0 || $this->passed === 0) {
            $this->error(
                'No valid relationships were inspected.'
            );

            return self::FAILURE;
        }

        $this->info(
            'All executed relationship checks passed.'
        );

        return self::SUCCESS;
    }

    /*
    |--------------------------------------------------------------------------
    | Model Discovery
    |--------------------------------------------------------------------------
    */

    private function discoverModels(): array
    {
        $classes = [];

        $directories = [
            app_path('Models'),
            app_path('Shared/Models'),
            app_path('Modules'),
        ];

        $appPath = str_replace(
            '\\',
            '/',
            app_path()
        );

        foreach ($directories as $directory) {
            if (!File::isDirectory($directory)) {
                continue;
            }

            foreach (File::allFiles($directory) as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $path = str_replace(
                    '\\',
                    '/',
                    $file->getPathname()
                );

                if (!str_contains($path, '/Models/')) {
                    continue;
                }

                $relativePath = substr(
                    $path,
                    strlen($appPath) + 1
                );

                $classes[] = 'App\\' . str_replace(
                    '/',
                    '\\',
                    substr($relativePath, 0, -4)
                );
            }
        }

        $classes = array_values(
            array_unique($classes)
        );

        sort($classes);

        return $classes;
    }

    /*
    |--------------------------------------------------------------------------
    | Relationship Discovery
    |--------------------------------------------------------------------------
    */

    private function inspectModel(
        Model $model,
        ReflectionClass $reflection
    ): void {
        foreach (
            $reflection->getMethods(
                ReflectionMethod::IS_PUBLIC
            ) as $method
        ) {
            if (!$this->isRelationshipMethod($method)) {
                continue;
            }

            $this->inspectRelationship(
                $model,
                $method
            );
        }
    }

    private function isRelationshipMethod(
        ReflectionMethod $method
    ): bool {
        if (
            $method->isStatic()
            || $method->getNumberOfParameters() > 0
        ) {
            return false;
        }

        $returnType = $method->getReturnType();

        if (!$returnType instanceof ReflectionNamedType) {
            return false;
        }

        if ($returnType->isBuiltin()) {
            return false;
        }

        return is_a(
            $returnType->getName(),
            Relation::class,
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Relationship Inspection
    |--------------------------------------------------------------------------
    */

    private function inspectRelationship(
        Model $model,
        ReflectionMethod $method
    ): void {
        $name = $method->getName();

        try {
            $relation = $method->invoke($model);

            if (!$relation instanceof Relation) {
                throw new \RuntimeException(
                    'Method did not return an Eloquent relationship.'
                );
            }

            $errors = $this->validateRelationship(
                $model,
                $relation
            );

            if (!empty($errors)) {
                $this->recordFailure(
                    get_class($model),
                    $name,
                    implode(' | ', $errors)
                );

                return;
            }

            /*
             * MorphTo requires a populated morph type
             * before its target can be fully validated.
             */

            if ($relation instanceof MorphTo) {
                $this->deferred++;

                $this->results[] = [
                    class_basename($model),
                    $name,
                    'DEFERRED',
                    'Morph columns valid; target requires data',
                ];

                return;
            }

            /*
             * Execute a read-only query to validate
             * relationship SQL and joined tables.
             */

            $relation->getQuery()
                ->limit(1)
                ->get();

            $this->passed++;

            if ($this->option('verbose-results')) {
                $this->results[] = [
                    class_basename($model),
                    $name,
                    'PASS',
                    class_basename($relation),
                ];
            }
        } catch (Throwable $exception) {
            $this->recordFailure(
                get_class($model),
                $name,
                $exception->getMessage()
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Relationship Validation
    |--------------------------------------------------------------------------
    */

    private function validateRelationship(
        Model $model,
        Relation $relation
    ): array {
        $errors = [];

        if ($relation instanceof MorphTo) {
            return array_merge(
                $this->validateColumn(
                    $model,
                    $relation->getForeignKeyName()
                ),
                $this->validateColumn(
                    $model,
                    $relation->getMorphType()
                )
            );
        }

        $related = $relation->getRelated();

        $schema = $related
            ->getConnection()
            ->getSchemaBuilder();

        if (!$schema->hasTable($related->getTable())) {
            return [
                'Related table does not exist: ' .
                    $related->getTable(),
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | BelongsTo
        |--------------------------------------------------------------------------
        */

        if ($relation instanceof BelongsTo) {
            $errors = array_merge(
                $errors,
                $this->validateColumn(
                    $model,
                    $relation->getForeignKeyName()
                ),
                $this->validateColumn(
                    $related,
                    $relation->getOwnerKeyName()
                )
            );
        }

        /*
        |--------------------------------------------------------------------------
        | HasOne / HasMany / MorphOne / MorphMany
        |--------------------------------------------------------------------------
        */

        if ($relation instanceof HasOneOrMany) {
            $errors = array_merge(
                $errors,
                $this->validateColumn(
                    $related,
                    $relation->getForeignKeyName()
                ),
                $this->validateColumn(
                    $model,
                    $relation->getLocalKeyName()
                )
            );
        }

        if ($relation instanceof MorphOneOrMany) {
            $errors = array_merge(
                $errors,
                $this->validateColumn(
                    $related,
                    $relation->getMorphType()
                )
            );
        }

        /*
        |--------------------------------------------------------------------------
        | BelongsToMany
        |--------------------------------------------------------------------------
        */

        if ($relation instanceof BelongsToMany) {
            $errors = array_merge(
                $errors,
                $this->validatePivot($relation),
                $this->validateColumn(
                    $model,
                    $relation->getParentKeyName()
                ),
                $this->validateColumn(
                    $related,
                    $relation->getRelatedKeyName()
                )
            );
        }

        return $errors;
    }

    /*
    |--------------------------------------------------------------------------
    | Column Validation
    |--------------------------------------------------------------------------
    */

    private function validateColumn(
        Model $model,
        string $column
    ): array {
        $schema = $model
            ->getConnection()
            ->getSchemaBuilder();

        $table = $model->getTable();

        if (!$schema->hasColumn($table, $column)) {
            return [
                "Missing column: {$table}.{$column}",
            ];
        }

        return [];
    }

    /*
    |--------------------------------------------------------------------------
    | Pivot Validation
    |--------------------------------------------------------------------------
    */

    private function validatePivot(
        BelongsToMany $relation
    ): array {
        $schema = $relation
            ->getRelated()
            ->getConnection()
            ->getSchemaBuilder();

        $table = $relation->getTable();

        if (!$schema->hasTable($table)) {
            return [
                "Missing pivot table: {$table}",
            ];
        }

        $columns = $schema->getColumnListing($table);

        $requiredColumns = array_unique([
            $relation->getForeignPivotKeyName(),
            $relation->getRelatedPivotKeyName(),
            ...$relation->getPivotColumns(),
        ]);

        $errors = [];

        foreach ($requiredColumns as $column) {
            if (!in_array($column, $columns, true)) {
                $errors[] =
                    "Missing pivot column: {$table}.{$column}";
            }
        }

        return $errors;
    }

    /*
    |--------------------------------------------------------------------------
    | Failure Reporting
    |--------------------------------------------------------------------------
    */

    private function recordFailure(
        string $class,
        string $relationship,
        string $message
    ): void {
        $this->failed++;

        $this->results[] = [
            class_basename($class),
            $relationship,
            'FAIL',
            $message,
        ];
    }
}
