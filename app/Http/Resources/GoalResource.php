<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\PatientGoal */
class GoalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'effective_from' => $this->effective_from?->toDateString(),
            'daily' => [
                'calories' => $this->calories,
                'protein_g' => $this->protein_g,
                'carbs_g' => $this->carbs_g,
                'fat_g' => $this->fat_g,
                'water_ml' => $this->water_ml,
            ],
            /** Meal-level targets used for the green / yellow / red zone. */
            'meals' => $this->mealTargets(),
            'weekly' => [
                'weight_change_kg' => $this->weekly_weight_change_kg,
                'active_days' => $this->active_days_target,
                'compliance_percent' => $this->weekly_compliance_target,
            ],
            'notes' => $this->notes,
            'set_by' => $this->whenLoaded('setter', fn () => $this->setter?->name),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
