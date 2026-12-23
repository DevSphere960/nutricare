<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientGoal extends Model
{
    public const DEFAULT_MEAL_SPLIT = ['breakfast' => 0.25, 'lunch' => 0.35, 'dinner' => 0.30, 'snack' => 0.10];

    protected $fillable = [
        'patient_id', 'set_by', 'calories', 'protein_g', 'carbs_g', 'fat_g', 'water_ml', 'meal_split',
        'weekly_weight_change_kg', 'active_days_target', 'weekly_compliance_target', 'notes',
        'is_active', 'effective_from',
    ];

    protected function casts(): array
    {
        return [
            'meal_split' => 'array',
            'weekly_weight_change_kg' => 'float',
            'is_active' => 'boolean',
            'effective_from' => 'date',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function setter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by');
    }

    /** Meal-level targets derived from the daily goals and the meal split. */
    public function mealTargets(): array
    {
        $split = $this->meal_split ?: self::DEFAULT_MEAL_SPLIT;
        $out = [];
        foreach (['breakfast', 'lunch', 'dinner', 'snack'] as $meal) {
            $f = (float) ($split[$meal] ?? self::DEFAULT_MEAL_SPLIT[$meal]);
            $out[$meal] = [
                'calories' => (int) round($this->calories * $f),
                'protein_g' => round($this->protein_g * $f, 1),
                'carbs_g' => round($this->carbs_g * $f, 1),
                'fat_g' => round($this->fat_g * $f, 1),
                'share' => $f,
            ];
        }

        return $out;
    }
}
