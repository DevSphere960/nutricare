<?php

namespace App\Services;

use App\Events\MessageSent;
use App\Events\MessagesRead;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class ChatService
{
    public function __construct(private PushNotificationService $push) {}

    public function send(Conversation $conversation, User $sender, ?string $body, ?UploadedFile $file = null): Message
    {
        $attachment = [];
        if ($file) {
            $attachment = [
                'attachment_path' => $file->storeAs("chat/{$conversation->id}", Str::uuid().'.'.$file->extension(), 'local'),
                'attachment_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'attachment_mime' => $file->getMimeType(),
                'attachment_size' => $file->getSize(),
            ];
        }

        $message = $conversation->messages()->create(['sender_id' => $sender->id, 'body' => $body] + $attachment);
        $conversation->update(['last_message_at' => $message->created_at]);
        $message->setRelation('sender', $sender)->setRelation('conversation', $conversation);

        rescue(fn () => broadcast(new MessageSent($message))->toOthers(), report: true);

        // Nutritionist -> patient: also push to the phone.
        if ($sender->id === $conversation->nutritionist_id) {
            $patient = $conversation->patient;
            $preview = $body ? Str::limit($body, 120) : 'Sent you an attachment: '.$message->attachment_name;
            $this->push->send($patient, $sender->name, $preview, 'chat', $sender, ['conversation_id' => $conversation->id]);
        }

        return $message;
    }

    /** Mark all messages from the other side as read; broadcasts read receipts. */
    public function markRead(Conversation $conversation, User $reader): int
    {
        $ids = $conversation->messages()
            ->where('sender_id', '!=', $reader->id)
            ->whereNull('read_at')
            ->pluck('id')
            ->all();

        if (! $ids) {
            return 0;
        }

        $now = now();
        Message::whereIn('id', $ids)->update(['read_at' => $now]);
        rescue(fn () => broadcast(new MessagesRead($conversation->id, $reader->id, $ids, $now->toIso8601String()))->toOthers(), report: true);

        return count($ids);
    }

    public function unreadCount(Conversation $conversation, User $reader): int
    {
        return $conversation->messages()->where('sender_id', '!=', $reader->id)->whereNull('read_at')->count();
    }
}
