<?php

namespace App\Modules\Services\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Services\Services\AppointmentNotificationInbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentNotificationController extends Controller
{
    public function __construct(
        private readonly AppointmentNotificationInbox $inbox
    ) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'unread_only' => ['sometimes', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        return response()->json([
            'data' => $this->inbox->paginate(
                $request->user(),
                (bool) ($validated['unread_only'] ?? false)
            ),
            'unread_count' => $this->inbox->unreadCount(
                $request->user()
            ),
        ])->header(
            'Cache-Control',
            'private, no-store'
        );
    }

    public function read(
        Request $request,
        int $notification
    ): JsonResponse {
        $this->inbox->markRead(
            $request->user(),
            $notification
        );

        return response()->json([
            'message' => 'Notification marked as read.',
            'unread_count' => $this->inbox->unreadCount(
                $request->user()
            ),
        ])->header(
            'Cache-Control',
            'private, no-store'
        );
    }

    public function readAll(Request $request): JsonResponse
    {
        $count = $this->inbox->markAllRead(
            $request->user()
        );

        return response()->json([
            'updated_count' => $count,
            'unread_count' => $this->inbox->unreadCount(
                $request->user()
            ),
        ])->header(
            'Cache-Control',
            'private, no-store'
        );
    }
}