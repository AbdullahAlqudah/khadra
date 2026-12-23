<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_admission_guard', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
        });
        DB::table('ai_admission_guard')->insert(['id' => 1]);

        Schema::create('ai_chat_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('ai_conversation_id')->constrained('ai_conversations')->restrictOnDelete();
            $table->uuid('request_key');
            $table->string('fingerprint', 64);
            $table->string('provider', 50);
            $table->string('model', 100);
            $table->string('consent_version', 30);
            $table->string('status', 20);
            $table->string('error_code', 60)->nullable();
            $table->foreignId('user_message_id')->nullable()->constrained('ai_messages')->restrictOnDelete();
            $table->foreignId('assistant_message_id')->nullable()->constrained('ai_messages')->restrictOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->unique(['user_id', 'request_key']);
            $table->index(['user_id', 'started_at']);
            $table->index(['ai_conversation_id', 'status']);
            $table->index('started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_chat_attempts');
        Schema::dropIfExists('ai_admission_guard');
    }
};
