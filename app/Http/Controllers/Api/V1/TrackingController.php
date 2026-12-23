<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AchievementService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Tracking', 'Quick logs for water, body weight and workouts.', weight: 5)]
class TrackingController extends Controller
{
    public function __construct(private AchievementService $achievements) {}

    /**
     * Log Water.
     */
    public function water(Request $request): JsonResponse
    {
        $data = $request->validate([
            /** @example 250 */
            'amount_ml' => ['required', 'integer', 'between:50,3000'],
            'logged_on' => ['nullable', 'date', 'before_or_equal:today', 'after:-7 days'],
        ]);
        $user = $request->user();
        $day = $data['logged_on'] ?? today()->toDateString();
        $user->waterLogs()->create(['logged_on' => $day, 'amount_ml' => $data['amount_ml']]);
        $this->achievements->evaluate($user);

        return response()->json(['data' => ['logged_on' => $day, 'total_ml' => (int) $user->waterLogs()->whereDate('logged_on', $day)->sum('amount_ml')]], 201);
    }

    /**
     * Log Weight.
     *
     * One entry per day; a later entry on the same day replaces the earlier one.
     */
    public function weight(Request $request): JsonResponse
    {
        $data = $request->validate([
            'weight_kg' => ['required', 'numeric', 'between:25,350'],
            'recorded_on' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
        $user = $request->user();
        $day = $data['recorded_on'] ?? today()->toDateString();
        $entry = $user->weightEntries()->updateOrCreate(['recorded_on' => $day], ['weight_kg' => $data['weight_kg']]);

        $latest = $user->weightEntries()->orderByDesc('recorded_on')->first();
        $user->patientProfile->update(['current_weight_kg' => $latest->weight_kg]);
        $this->achievements->evaluate($user);

        return response()->json(['data' => ['recorded_on' => $entry->recorded_on->toDateString(), 'weight_kg' => $entry->weight_kg]], 201);
    }

    /**
     * Log a Workout.
     *
     * Counts toward the weekly exercise-days goal.
     */
    public function activity(Request $request): JsonResponse
    {
        $data = $request->validate([
            /** @example walking */
            'activity_type' => ['required', 'string', 'max:60'],
            'duration_min' => ['required', 'integer', 'between:5,600'],
            'performed_on' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
        $log = $request->user()->activityLogs()->create([
            'activity_type' => $data['activity_type'],
            'duration_min' => $data['duration_min'],
            'performed_on' => $data['performed_on'] ?? today()->toDateString(),
        ]);

        return response()->json(['data' => ['id' => $log->id, 'activity_type' => $log->activity_type, 'duration_min' => (int) $log->duration_min, 'performed_on' => $log->performed_on->toDateString()]], 201);
    }
}
