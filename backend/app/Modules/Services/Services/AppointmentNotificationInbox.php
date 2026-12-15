<?php

namespace App\Modules\Services\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AppointmentNotificationInbox
{
    public function paginate(
        User $user,
        bool $unreadOnly = false
    ) {
        return DB::table(
            'agricultural_appointment_notifications'
        )
            ->where('recipient_user_id', $user->id)
            ->when(
                $unreadOnly,
                fn ($query) => $query->whereNull('read_at')
            )
            ->select([
                'id',
                'notification_type',
                'payload',
                'read_at',
                'created_at',
            ])
            ->orderByDesc('id')
            ->paginate(20)
            ->through(function ($notification) {
                $notification->payload = json_decode(
                    $notification->payload,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );

                return $notification;
            });
    }

    public function unreadCount(User $user): int
    {
        return DB::table(
            'agricultural_appointment_notifications'
        )
            ->where('recipient_user_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    public function markRead(
        User $user,
        int $notificationId
    ): void {
        DB::transaction(function () use (
            $user,
            $notificationId
        ): void {
            $query = DB::table(
                'agricultural_appointment_notifications'
            )
                ->where('recipient_user_id', $user->id)
                ->where('id', $notificationId);

            $notification = $query
                ->lockForUpdate()
                ->first();

            abort_unless($notification, 404);

            if ($notification->read_at === null) {
                $query->update([
                    'read_at' => now('UTC'),
                ]);
            }
        });
    }

    public function markAllRead(User $user): int
    {
        return DB::table(
            'agricultural_appointment_notifications'
        )
            ->where('recipient_user_id', $user->id)
            ->whereNull('read_at')
            ->update([
                'read_at' => now('UTC'),
            ]);
    }
}