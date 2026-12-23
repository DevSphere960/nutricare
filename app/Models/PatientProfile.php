<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientProfile extends Model
{
    protected $fillable = [
        'user_id', 'nutritionist_id', 'age', 'gender', 'height_cm', 'starting_weight_kg',
        'current_weight_kg', 'target_weight_kg', 'activity_level', 'allergies', 'dietary_notes',
        'last_meal_logged_at',
    ];

    protected function casts(): array
    {
        return [
            'height_cm' => 'float',
            'starting_weight_kg' => 'float',
            'current_weight_kg' => 'float',
            'target_weight_kg' => 'float',
            'last_meal_logged_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function nutritionist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nutritionist_id');
    }

    public function bmi(): ?float
    {
        $m = $this->height_cm / 100;

        return $m > 0 ? round($this->current_weight_kg / ($m * $m), 1) : null;
    }

    /** Allergy keywords, lower-cased, used by the zone engine for exclusion checks. */
    public function allergyKeywords(): array
    {
        return collect(preg_split('/[,;\n]+/', (string) $this->allergies))
            ->map(fn ($s) => mb_strtolower(trim($s)))
            ->filter()
            ->values()
            ->all();
    }
}
