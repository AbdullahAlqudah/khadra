<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\File;
use ReflectionClass;
use Throwable;

class InspectModelsCommand extends Command
{
    protected $signature = 'khadra:inspect-models';

    protected $description =
    'Inspect KHADRA models and validate database mappings';

    private int $passed = 0;

    private int $failed = 0;

    private array $results = [];

    public function handle(): int
    {
        $this->newLine();

        $this->info('KHADRA - Model Inspector');

        $this->line(str_repeat('=', 60));

        $classes = $this->discoverClasses();

        foreach ($classes as $class) {
            $this->inspectModel($class);
        }

        $this->newLine();

        $this->table(
            ['Model', 'Table', 'Status', 'Details'],
            $this->results
        );

        $this->newLine();

        $this->info('Inspection Summary');

        $this->line(
            'Total Models: ' .
                ($this->passed + $this->failed)
        );

        $this->info(
            'Passed: ' . $this->passed
        );

        $this->line(
            'Failed: ' . $this->failed
        );

        if ($this->failed > 0) {
            $this->error(
                'Model inspection failed.'
            );

            return self::FAILURE;
        }

        if ($this->passed === 0) {
            $this->error(
                'No models were discovered.'
            );

            return self::FAILURE;
        }

        $this->info(
            'All discovered models passed inspection.'
        );

        return self::SUCCESS;
    }

    /*
    |--------------------------------------------------------------------------
    | Model Discovery
    |--------------------------------------------------------------------------
    */

    private function discoverClasses(): array
    {
        $classes = [];

        $directories = [
            app_path('Models'),
            app_path('Shared/Models'),
            app_path('Modules'),
        ];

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

                $appPath = str_replace(
                    '\\',
                    '/',
                    app_path()
                );

                $relativePath = substr(
                    $path,
                    strlen($appPath) + 1
                );

                $class = 'App\\' . str_replace(
                    '/',
                    '\\',
                    substr($relativePath, 0, -4)
                );

                $classes[] = $class;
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
    | Model Inspection
    |--------------------------------------------------------------------------
    */

    private function inspectModel(string $class): void
    {
        $table = '-';

        try {
            if (!class_exists($class)) {
                $this->recordFailure(
                    $class,
                    $table,
                    'Class could not be loaded.'
                );

                return;
            }

            $reflection = new ReflectionClass($class);

            if ($reflection->isAbstract()) {
                return;
            }

            if (!$reflection->isSubclassOf(Model::class)) {
                return;
            }

            /** @var Model $model */
            $model = $reflection->newInstance();

            $table = $model->getTable();

            $schema = $model
                ->getConnection()
                ->getSchemaBuilder();

            if (!$schema->hasTable($table)) {
                $this->recordFailure(
                    $class,
                    $table,
                    'Database table does not exist.'
                );

                return;
            }

            $columns = $schema->getColumnListing(
                $table
            );

            $errors = [];

            $errors = array_merge(
                $errors,
                $this->validatePrimaryKey(
                    $model,
                    $columns
                ),
                $this->validateFillable(
                    $model,
                    $columns
                ),
                $this->validateCasts(
                    $model,
                    $columns
                ),
                $this->validateTimestamps(
                    $model,
                    $columns
                ),
                $this->validateSoftDeletes(
                    $model,
                    $columns
                ),
                $this->validateUniqueIds(
                    $model,
                    $columns
                ),
                $this->validateRouteKey(
                    $model,
                    $columns
                )
            );

            if (!empty($errors)) {
                $this->recordFailure(
                    $class,
                    $table,
                    implode(' | ', $errors)
                );

                return;
            }

            // Read-only query to validate table access.
            $model->newQuery()->limit(1)->get();

            $this->passed++;

            $this->results[] = [
                class_basename($class),
                $table,
                'PASS',
                'Mapping valid',
            ];
        } catch (Throwable $exception) {
            $this->recordFailure(
                $class,
                $table,
                $exception->getMessage()
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Primary Key Validation
    |--------------------------------------------------------------------------
    */

    private function validatePrimaryKey(
        Model $model,
        array $columns
    ): array {
        $primaryKey = $model->getKeyName();

        if (!in_array($primaryKey, $columns, true)) {
            return [
                "Missing primary key column: {$primaryKey}",
            ];
        }

        return [];
    }

    /*
    |--------------------------------------------------------------------------
    | Fillable Validation
    |--------------------------------------------------------------------------
    */

    private function validateFillable(
        Model $model,
        array $columns
    ): array {
        $errors = [];

        foreach ($model->getFillable() as $field) {
            if (!in_array($field, $columns, true)) {
                $errors[] =
                    "Invalid fillable field: {$field}";
            }
        }

        return $errors;
    }

    /*
    |--------------------------------------------------------------------------
    | Cast Validation
    |--------------------------------------------------------------------------
    */

    private function validateCasts(
        Model $model,
        array $columns
    ): array {
        $errors = [];

        foreach ($model->getCasts() as $field => $cast) {
            if (!in_array($field, $columns, true)) {
                $errors[] =
                    "Invalid cast field: {$field}";
            }
        }

        return $errors;
    }

    /*
    |--------------------------------------------------------------------------
    | Timestamp Validation
    |--------------------------------------------------------------------------
    */

    private function validateTimestamps(
        Model $model,
        array $columns
    ): array {
        if (!$model->usesTimestamps()) {
            return [];
        }

        $errors = [];

        $createdAt = $model->getCreatedAtColumn();

        $updatedAt = $model->getUpdatedAtColumn();

        if (
            $createdAt !== null
            && !in_array($createdAt, $columns, true)
        ) {
            $errors[] =
                "Missing timestamp: {$createdAt}";
        }

        if (
            $updatedAt !== null
            && !in_array($updatedAt, $columns, true)
        ) {
            $errors[] =
                "Missing timestamp: {$updatedAt}";
        }

        return $errors;
    }

    /*
    |--------------------------------------------------------------------------
    | Soft Delete Validation
    |--------------------------------------------------------------------------
    */

    private function validateSoftDeletes(
        Model $model,
        array $columns
    ): array {
        $traits = class_uses_recursive($model);

        if (!in_array(SoftDeletes::class, $traits, true)) {
            return [];
        }

        $column = $model->getDeletedAtColumn();

        if (!in_array($column, $columns, true)) {
            return [
                "Missing soft delete column: {$column}",
            ];
        }

        return [];
    }

    /*
    |--------------------------------------------------------------------------
    | Unique Identifier Validation
    |--------------------------------------------------------------------------
    */

    private function validateUniqueIds(
        Model $model,
        array $columns
    ): array {
        if (!$model->usesUniqueIds()) {
            return [];
        }

        $errors = [];

        foreach ($model->uniqueIds() as $column) {
            if (!in_array($column, $columns, true)) {
                $errors[] =
                    "Missing unique ID column: {$column}";
            }
        }

        return $errors;
    }

    /*
    |--------------------------------------------------------------------------
    | Route Key Validation
    |--------------------------------------------------------------------------
    */

    private function validateRouteKey(
        Model $model,
        array $columns
    ): array {
        $routeKey = $model->getRouteKeyName();

        if (!in_array($routeKey, $columns, true)) {
            return [
                "Missing route key column: {$routeKey}",
            ];
        }

        return [];
    }

    /*
    |--------------------------------------------------------------------------
    | Failure Reporting
    |--------------------------------------------------------------------------
    */

    private function recordFailure(
        string $class,
        string $table,
        string $message
    ): void {
        $this->failed++;

        $this->results[] = [
            class_basename($class),
            $table,
            'FAIL',
            $message,
        ];
    }
}
