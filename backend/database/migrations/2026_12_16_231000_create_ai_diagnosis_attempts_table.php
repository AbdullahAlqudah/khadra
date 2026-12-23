<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_diagnosis_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_plant_diagnosis_id')->constrained('ai_plant_diagnoses')->restrictOnDelete();
            $table->unsignedSmallInteger('attempt_no');
            $table->string('provider', 50);
            $table->string('model', 100)->nullable();
            $table->string('consent_version', 30);
            $table->string('status', 20);
            $table->string('error_code', 60)->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->unique(['ai_plant_diagnosis_id', 'attempt_no'], 'ai_diagnosis_attempt_unique');
            $table->index(['started_at', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_diagnosis_attempts');
    }
};
