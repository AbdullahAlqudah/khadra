<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();

            $table->string('code', 50)->unique();

            $table->string('name_ar', 150);
            $table->string('name_en', 150);

            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();

            $table->boolean('requires_verification')
                ->default(true);

            $table->boolean('is_active')
                ->default(true);

            $table->timestamps();
        });

        Schema::create('partner_activities', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('partner_id')
                ->constrained('partners')
                ->restrictOnDelete();

            $table->foreignId('activity_id')
                ->constrained('activities')
                ->restrictOnDelete();

            $table->string('status', 30)
                ->default('inactive')
                ->index();

            $table->string('verification_status', 30)
                ->default('unverified')
                ->index();

            $table->string('approval_status', 30)
                ->default('pending')
                ->index();

            $table->foreignId('approved_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('approved_at')->nullable();

            $table->dateTime('suspended_at')->nullable();

            $table->text('suspension_reason')->nullable();

            $table->dateTime('license_expires_at')->nullable();

            $table->timestamps();

            $table->unique([
                'partner_id',
                'activity_id'
            ]);
        });

        Schema::create('partner_activity_status_history', function (Blueprint $table) {
            $table->id();

            $table->foreignId('partner_activity_id')
                ->constrained('partner_activities')
                ->restrictOnDelete();

            $table->foreignId('changed_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('status_type', 30);

            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30);

            $table->text('reason')->nullable();

            $table->dateTime('created_at')->useCurrent();

            $table->index(
                ['partner_activity_id', 'created_at'],
                'partner_activity_history_lookup_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_activity_status_history');
        Schema::dropIfExists('partner_activities');
        Schema::dropIfExists('activities');
    }
};
