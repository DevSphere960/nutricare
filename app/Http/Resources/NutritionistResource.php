<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class NutritionistResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $p = $this->nutritionistProfile;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar_url' => $this->avatar_url,
            'title' => $p?->title,
            'specialization' => $p?->specialization,
            'specializations' => $p?->specializations ?? [],
            'bio' => $p?->bio,
            'license_number' => $p?->license_number,
            'qualifications' => $p?->qualifications ?? [],
            'consultation_hours' => $p?->consultation_hours ?? [],
            'clinic_name' => $p?->clinic_name,
            'clinic_address' => $p?->clinic_address,
        ];
    }
}
