<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'agricultural_appointment_events',
            function (Blueprint $table) {
                $table->id();

                $table->foreignId('appointment_id');

                $table->foreignId('actor_user_id')
                    ->nullable();

                $table->string('event_type', 40);

                $table->string('previous_status', 30)
                    ->nullable();

                $table->string('current_status', 30)
                    ->nullable();

                $table->json('metadata')->nullable();

                $table->dateTime('occurred_at');

                $table->foreign(
                    'appointment_id',
                    'aae_appointment_fk'
                )
                    ->references('id')
                    ->on('agricultural_service_appointments')
                    ->restrictOnDelete();

                $table->foreign(
                    'actor_user_id',
                    'aae_actor_fk'
                )
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();

                $table->index(
                    ['appointment_id', 'occurred_at'],
                    'aae_appointment_time_idx'
                );

                $table->index(
                    ['event_type', 'occurred_at'],
                    'aae_type_time_idx'
                );
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'agricultural_appointment_events'
        );
    }
};