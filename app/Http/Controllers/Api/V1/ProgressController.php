<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AchievementResource;
use App\Services\NutritionIntelligenceService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Progress', 'Adherence score, streaks, weekly goal progress, weight trend and achievements.', weight: 6)]
class ProgressController extends Controller
{
    /**
     * Get Progress.
     *
     * Adherence score, streaks, weekly goal progress, weight trend and achievements.
     */
    public function show(Request $request, NutritionIntelligenceService $intel): JsonResponse
    {
        $user = $request->user();
        $snap = $intel->snapshot($user);
        $adherence = $intel->adherence($snap);
        $p = $user->patientProfile;

        return response()->json(['data' => [
            'adherence' => [
                'score' => $adherence['score'],
                'band' => $adherence['band'],
                'components' => $adherence['components'],
                'green_rate' => $adherence['green_rate'],
            ],
            'streak' => [
                'current_days' => $adherence['streak'],
                'logged_days_last_14' => $adherence['logged_days'],
            ],
            'weekly' => $intel->weeklyProgress($snap),
            'today' => collect($snap['series'])->last(),
            'last_14_days' => array_slice($snap['series'], -14),
            'weight' => [
                'starting_kg' => $p->starting_weight_kg,
                'current_kg' => $p->current_weight_kg,
                'target_kg' => $p->target_weight_kg,
                'trend' => $intel->weightTrend($snap['weights'], 21),
                'history' => $snap['weights'],
            ],
            'achievements' => AchievementResource::collection($user->achievements()->orderByDesc('patient_achievements.awarded_at')->get()),
        ]]);
    }
}
