<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'agricultural_appointment_responses',
            function (Blueprint $table) {
                $table->id();

                $table->foreignId('appointment_id');
                $table->foreignId('actor_user_id');

                $table->enum('actor_role', [
                    'customer',
                    'expert',
                ]);

                $table->enum('decision', [
                    'confirmed',
                    'declined',
                ]);

                $table->dateTime('responded_at');

                $table->unique(
                    ['appointment_id', 'actor_role'],
                    'aar_appointment_role_uq'
                );

                $table->foreign(
                    'appointment_id',
                    'aar_appointment_fk'
                )
                    ->references('id')
                    ->on('agricultural_service_appointments')
                    ->restrictOnDelete();

                $table->foreign(
                    'actor_user_id',
                    'aar_actor_fk'
                )
                    ->references('id')
                    ->on('users')
                    ->restrictOnDelete();
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'agricultural_appointment_responses'
        );
    }
};