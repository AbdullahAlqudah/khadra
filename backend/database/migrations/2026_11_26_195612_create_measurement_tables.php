<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();

            $table->string('code', 30)->unique();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->string('symbol', 20);

            $table->string('dimension', 30)->index();

            $table->boolean('is_base_unit')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });

        Schema::create('unit_conversions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('from_unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('to_unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->decimal('factor', 24, 12);
            $table->decimal('offset', 24, 12)->default(0);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(['from_unit_id', 'to_unit_id']);
        });

        DB::statement(
            'ALTER TABLE unit_conversions
             ADD CONSTRAINT chk_unit_conversion_factor
             CHECK (factor > 0)'
        );

        DB::statement(
            'ALTER TABLE unit_conversions
             ADD CONSTRAINT chk_unit_conversion_distinct
             CHECK (from_unit_id <> to_unit_id)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_conversions');
        Schema::dropIfExists('units');
    }
};