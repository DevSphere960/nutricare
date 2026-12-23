<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeightEntry extends Model
{
    protected $fillable = ['patient_id', 'recorded_on', 'weight_kg'];

    protected function casts(): array
    {
        return ['recorded_on' => 'date', 'weight_kg' => 'float'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }
}
