<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_images', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_id')->nullable()->constrained('products')->restrictOnDelete();
            $table->foreignId('plant_species_id')->nullable()->constrained('plant_species')->restrictOnDelete();
            $table->string('alt_ar', 200);
            $table->string('alt_en', 200);
            $table->string('credit', 250);
            $table->string('rights', 250);
            $table->string('status', 20)->default('draft');
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['product_id', 'status']);
            $table->index(['plant_species_id', 'status']);
        });

        DB::statement('ALTER TABLE catalog_images ADD CONSTRAINT catalog_images_one_owner CHECK ((product_id IS NULL) <> (plant_species_id IS NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_images');
    }
};
