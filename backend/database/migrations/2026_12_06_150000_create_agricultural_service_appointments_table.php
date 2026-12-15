<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $name = 'agricultural_service_appointments';

        if (!Schema::hasTable($name)) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->ulid('public_id')->unique();

                $table->foreignId('agricultural_service_request_id');
                $table->foreignId('expert_user_id');
                $table->foreignId('created_by_user_id');

                $table->enum('consultation_mode', [
                    'online',
                    'field',
                ]);

                $table->dateTime('starts_at');
                $table->dateTime('ends_at');

                $table->enum('status', [
                    'proposed',
                    'confirmed',
                    'declined',
                    'cancelled',
                    'completed',
                ])->default('proposed');

                $table->dateTime('responded_at')->nullable();
                $table->dateTime('cancelled_at')->nullable();
                $table->dateTime('completed_at')->nullable();

                $table->timestamps();
            });
        }

        $required = [
            'id',
            'public_id',
            'agricultural_service_request_id',
            'expert_user_id',
            'created_by_user_id',
            'consultation_mode',
            'starts_at',
            'ends_at',
            'status',
            'responded_at',
            'cancelled_at',
            'completed_at',
            'created_at',
            'updated_at',
        ];

        if (!Schema::hasColumns($name, $required)) {
            throw new RuntimeException(
                'Existing appointment table has an incompatible structure.'
            );
        }

        $relations = [
            'agricultural_service_request_id' => [
                'table' => 'agricultural_service_requests',
                'name' => 'asa_request_fk',
            ],
            'expert_user_id' => [
                'table' => 'users',
                'name' => 'asa_expert_fk',
            ],
            'created_by_user_id' => [
                'table' => 'users',
                'name' => 'asa_creator_fk',
            ],
        ];

        foreach ($relations as $column => $relation) {
            $keys = collect(Schema::getForeignKeys($name));

            $existing = $keys->first(
                fn ($key) => $key['columns'] === [$column]
            );

            if ($existing) {
                if (
                    $existing['foreign_table'] !== $relation['table']
                    || $existing['foreign_columns'] !== ['id']
                    || !in_array(
                        strtolower($existing['on_delete']),
                        ['restrict', 'no action'],
                        true
                    )
                ) {
                    throw new RuntimeException(
                        "Incompatible foreign key: $column"
                    );
                }

                continue;
            }

            $orphanExists = DB::table("$name as appointment")
                ->leftJoin(
                    $relation['table'] . ' as parent',
                    "appointment.$column",
                    '=',
                    'parent.id'
                )
                ->whereNull('parent.id')
                ->exists();

            if ($orphanExists) {
                throw new RuntimeException(
                    "Orphan records detected: $column"
                );
            }

            Schema::table(
                $name,
                function (Blueprint $table) use ($column, $relation) {
                    $table->foreign($column, $relation['name'])
                        ->references('id')
                        ->on($relation['table'])
                        ->restrictOnDelete();
                }
            );
        }

        $indexes = [
            'asa_expert_schedule_idx' => [
                'expert_user_id',
                'status',
                'starts_at',
                'ends_at',
            ],
            'asa_request_status_idx' => [
                'agricultural_service_request_id',
                'status',
            ],
        ];

        foreach ($indexes as $indexName => $columns) {
            $existing = collect(Schema::getIndexes($name))
                ->firstWhere('name', $indexName);

            if ($existing) {
                if ($existing['columns'] !== $columns) {
                    throw new RuntimeException(
                        "Incompatible index: $indexName"
                    );
                }

                continue;
            }

            Schema::table(
                $name,
                function (Blueprint $table) use ($columns, $indexName) {
                    $table->index($columns, $indexName);
                }
            );
        }

        $publicIdUnique = collect(Schema::getIndexes($name))
            ->contains(
                fn ($index) =>
                    $index['unique']
                    && $index['columns'] === ['public_id']
            );

        if (!$publicIdUnique) {
            Schema::table($name, function (Blueprint $table) {
                $table->unique('public_id', 'asa_public_id_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agricultural_service_appointments');
    }
};