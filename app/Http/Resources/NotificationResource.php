<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\PushNotification */
class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'body' => $this->body,
            /** Screen the app should open: meal_log, goal_update, chat, progress, achievements, general. */
            'action_route' => $this->action_route,
            /** Extra keys for deep-linking (e.g. conversation_id, achievement_code). */
            'payload' => $this->data ?? (object) [],
            'sender' => $this->sender?->name,
            'read_at' => $this->read_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
