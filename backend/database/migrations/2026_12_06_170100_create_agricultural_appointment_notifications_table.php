<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'agricultural_appointment_notifications',
            function (Blueprint $table) {
                $table->id();

                $table->foreignId('event_id');

                $table->foreignId('recipient_user_id');

                $table->string('notification_type', 50);

                $table->json('payload');

                $table->dateTime('read_at')->nullable();

                $table->dateTime('created_at');

                $table->foreign(
                    'event_id',
                    'aan_event_fk'
                )
                    ->references('id')
                    ->on('agricultural_appointment_events')
                    ->restrictOnDelete();

                $table->foreign(
                    'recipient_user_id',
                    'aan_recipient_fk'
                )
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete();

                $table->unique(
                    ['event_id', 'recipient_user_id'],
                    'aan_event_recipient_uq'
                );

                $table->index(
                    ['recipient_user_id', 'read_at', 'id'],
                    'aan_recipient_read_idx'
                );
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'agricultural_appointment_notifications'
        );
    }
};