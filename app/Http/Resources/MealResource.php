<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\MealLog */
class MealResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'meal_type' => $this->meal_type,
            'title' => $this->title,
            'logged_at' => $this->logged_at->toIso8601String(),
            'calories' => $this->calories,
            'protein_g' => $this->protein_g,
            'carbs_g' => $this->carbs_g,
            'fat_g' => $this->fat_g,
            'fiber_g' => $this->fiber_g,
            'sodium_mg' => $this->sodium_mg,
            'zone' => $this->zone,
            'zone_reasons' => $this->zone_reasons ?? [],
            'source' => $this->source,
            'photo_url' => $this->photo_url,
            'items' => $this->items ?? [],
            'notes' => $this->notes,
        ];
    }
}
