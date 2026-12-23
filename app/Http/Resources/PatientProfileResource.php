<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class PatientProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $p = $this->patientProfile;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar_url' => $this->avatar_url,
            'must_change_password' => (bool) $this->must_change_password,
            'age' => $p->age,
            'gender' => $p->gender,
            'height_cm' => $p->height_cm,
            'starting_weight_kg' => $p->starting_weight_kg,
            'current_weight_kg' => $p->current_weight_kg,
            'target_weight_kg' => $p->target_weight_kg,
            'bmi' => $p->bmi(),
            'activity_level' => $p->activity_level,
            'allergies' => $p->allergies,
            'dietary_notes' => $p->dietary_notes,
            'nutritionist' => new NutritionistResource($p->nutritionist),
        ];
    }
}
