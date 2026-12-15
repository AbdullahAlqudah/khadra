<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();

            $table->string('group', 100)->index();

            $table->string('key', 150)->unique();

            $table->json('value')->nullable();

            $table->string('value_type', 30)
                ->default('string');

            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();

            $table->boolean('is_public')->default(false);

            $table->boolean('is_editable')->default(true);

            $table->foreignId('updated_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
