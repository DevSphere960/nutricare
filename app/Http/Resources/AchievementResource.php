<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Achievement */
class AchievementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'icon' => $this->icon,
            'color' => $this->color,
            'type' => $this->type,
            'note' => $this->pivot?->note,
            'awarded_at' => $this->pivot?->awarded_at ? \Carbon\Carbon::parse($this->pivot->awarded_at)->toIso8601String() : null,
        ];
    }
}
