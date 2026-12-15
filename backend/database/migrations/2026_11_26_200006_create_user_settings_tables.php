<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('language_id')
                ->nullable()
                ->constrained('languages')
                ->restrictOnDelete();

            $table->foreignId('currency_id')
                ->nullable()
                ->constrained('currencies')
                ->restrictOnDelete();

            $table->string('timezone', 100)
                ->default('Asia/Amman');

            $table->string('theme', 20)
                ->default('light');

            $table->boolean('email_notifications')
                ->default(true);

            $table->boolean('sms_notifications')
                ->default(false);

            $table->boolean('push_notifications')
                ->default(true);

            $table->json('preferences')->nullable();

            $table->timestamps();
        });

        Schema::create('user_security_settings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();

            $table->text('two_factor_secret')->nullable();

            $table->text('two_factor_recovery_codes')
                ->nullable();

            $table->dateTime('two_factor_confirmed_at')
                ->nullable();

            $table->dateTime('password_changed_at')
                ->nullable();

            $table->boolean('login_notifications')
                ->default(true);

            $table->timestamps();
        });

        Schema::create('user_status_history', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('changed_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30);

            $table->text('reason')->nullable();

            $table->dateTime('created_at')->useCurrent();

            $table->index([
                'user_id',
                'created_at'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_status_history');
        Schema::dropIfExists('user_security_settings');
        Schema::dropIfExists('user_preferences');
    }
};