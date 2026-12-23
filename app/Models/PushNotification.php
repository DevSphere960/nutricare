<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushNotification extends Model
{
    public const ROUTES = ['meal_log', 'goal_update', 'chat', 'progress', 'achievements', 'general'];

    protected $fillable = [
        'patient_id', 'sender_id', 'batch_id', 'title', 'body', 'action_route', 'data',
        'status', 'error', 'sent_at', 'read_at',
    ];

    protected function casts(): array
    {
        return ['data' => 'array', 'sent_at' => 'datetime', 'read_at' => 'datetime'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
