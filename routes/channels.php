<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', fn (User $user, int $id) => $user->id === $id);

Broadcast::channel('conversation.{conversation}', function (User $user, Conversation $conversation) {
    return $user->isActive() && $conversation->hasParticipant($user);
});
