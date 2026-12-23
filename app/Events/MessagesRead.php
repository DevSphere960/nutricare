<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

class MessagesRead implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets;

    /** @param array<int,int> $messageIds */
    public function __construct(public int $conversationId, public int $readerId, public array $messageIds, public string $readAt) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("conversation.{$this->conversationId}")];
    }

    public function broadcastAs(): string
    {
        return 'messages.read';
    }

    public function broadcastWith(): array
    {
        return ['reader_id' => $this->readerId, 'message_ids' => $this->messageIds, 'read_at' => $this->readAt];
    }
}
