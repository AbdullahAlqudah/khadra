<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->char('iso2', 2)->unique();
            $table->char('iso3', 3)->unique();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('phone_code', 10)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('governorates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('country_id')
                ->constrained('countries')
                ->restrictOnDelete();

            $table->string('code', 30);
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['country_id', 'code']);
        });

        Schema::create('districts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('governorate_id')
                ->constrained('governorates')
                ->restrictOnDelete();

            $table->string('code', 30);
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['governorate_id', 'code']);
        });

        Schema::create('localities', function (Blueprint $table) {
            $table->id();

            $table->foreignId('district_id')
                ->constrained('districts')
                ->restrictOnDelete();

            $table->string('code', 30);
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('type', 30)->nullable();

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['district_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('localities');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('governorates');
        Schema::dropIfExists('countries');
    }
};