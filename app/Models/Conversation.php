<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    protected $fillable = ['nutritionist_id', 'patient_id', 'last_message_at'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    public function nutritionist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nutritionist_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function hasParticipant(User $user): bool
    {
        return in_array($user->id, [$this->nutritionist_id, $this->patient_id], true);
    }

    public function otherParticipantId(User $user): int
    {
        return $user->id === $this->nutritionist_id ? $this->patient_id : $this->nutritionist_id;
    }

    /** The single conversation between a patient and the nutritionist assigned to them. */
    public static function forPatient(User $patient): self
    {
        return static::firstOrCreate([
            'nutritionist_id' => $patient->patientProfile->nutritionist_id,
            'patient_id' => $patient->id,
        ]);
    }
}
