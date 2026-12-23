<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class Message extends Model
{
    protected $fillable = [
        'conversation_id', 'sender_id', 'body', 'attachment_path', 'attachment_name',
        'attachment_mime', 'attachment_size', 'read_at',
    ];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /** Short-lived signed URL; attachments live on the private disk. */
    public function attachmentUrl(): ?string
    {
        if (! $this->attachment_path) {
            return null;
        }

        return URL::temporarySignedRoute('attachments.show', now()->addMinutes(30), ['message' => $this->id]);
    }
}
