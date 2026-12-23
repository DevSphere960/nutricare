<?php

namespace App\Services;

use App\Models\MealLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class MealLogService
{
    public function __construct(
        private ZoneEngine $zones,
        private AchievementService $achievements,
        private AllergenMatcher $allergens,
    ) {}

    public function log(User $patient, array $data, ?UploadedFile $photo = null): MealLog
    {
        $patient->loadMissing(['patientProfile', 'activeGoal']);

        $nutrients = [
            'calories' => (int) $data['calories'],
            'protein_g' => (float) $data['protein_g'],
            'carbs_g' => (float) $data['carbs_g'],
            'fat_g' => (float) $data['fat_g'],
        ];
        $allergyKeywords = $patient->patientProfile->allergyKeywords();
        if (isset($data['restaurant_id'])) {
            // QR menu dishes carry coded allergens (EU/TGK list); add the matching codes' tokens.
            $allergyKeywords = [...$allergyKeywords, ...$this->allergens->tokensFor($allergyKeywords)];
        }

        $eval = $this->zones->evaluate(
            $nutrients,
            $data['meal_type'],
            $patient->activeGoal,
            $allergyKeywords,
            $data['items'] ?? null,
            $data['title'],
        );

        $meal = $patient->meals()->create($nutrients + [
            'meal_type' => $data['meal_type'],
            'logged_at' => $data['logged_at'] ?? now(),
            'title' => $data['title'],
            'notes' => $data['notes'] ?? null,
            'fiber_g' => $data['fiber_g'] ?? null,
            'sodium_mg' => $data['sodium_mg'] ?? null,
            'items' => $data['items'] ?? null,
            // Only set by server-side code (QR menu basket), never taken from request input.
            'micronutrients' => $data['micronutrients'] ?? null,
            'restaurant_id' => $data['restaurant_id'] ?? null,
            'source' => $data['source'] ?? ($photo ? 'photo' : 'manual'),
            'photo_path' => $photo?->store("meals/{$patient->id}", 'public'),
            'zone' => $eval['zone'],
            'zone_reasons' => $eval['reasons'],
        ]);

        $profile = $patient->patientProfile;
        if (! $profile->last_meal_logged_at || $meal->logged_at->gt($profile->last_meal_logged_at)) {
            $profile->update(['last_meal_logged_at' => $meal->logged_at]);
        }

        $this->achievements->evaluate($patient);

        $meal->zoneDetail = $eval;

        return $meal;
    }
}
