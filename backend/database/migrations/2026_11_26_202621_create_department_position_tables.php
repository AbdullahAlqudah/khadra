<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('departments')
                ->restrictOnDelete();

            $table->string('code', 50);

            $table->string('name_ar', 150);
            $table->string('name_en', 150);

            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                ['organization_id', 'code'],
                'organization_department_code_unique'
            );
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('department_id')
                ->constrained('departments')
                ->restrictOnDelete();

            $table->string('code', 50);

            $table->string('title_ar', 150);
            $table->string('title_en', 150);

            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();

            $table->string('job_level', 30)->nullable();

            $table->boolean('is_managerial')->default(false);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                ['department_id', 'code'],
                'department_position_code_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('positions');
        Schema::dropIfExists('departments');
    }
};
