<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Notifications', 'In-app notification history and Firebase Cloud Messaging (FCM) device tokens for push notifications.', weight: 8)]
class NotificationController extends Controller
{
    /**
     * List Notifications.
     *
     * In-app notification history, newest first.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['unread' => ['nullable', 'boolean'], 'per_page' => ['nullable', 'integer', 'between:5,100']]);
        $user = $request->user();

        $items = $user->pushNotifications()
            ->with('sender')
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return NotificationResource::collection($items)->additional([
            'unread_count' => $user->pushNotifications()->whereNull('read_at')->count(),
        ]);
    }

    /**
     * Mark Notification as Read.
     */
    public function markRead(Request $request, int $notification): NotificationResource
    {
        $n = $request->user()->pushNotifications()->findOrFail($notification);
        $n->read_at ??= now();
        $n->save();

        return new NotificationResource($n->load('sender'));
    }

    /**
     * Mark All Notifications as Read.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        $count = $request->user()->pushNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['marked' => $count]);
    }
}
