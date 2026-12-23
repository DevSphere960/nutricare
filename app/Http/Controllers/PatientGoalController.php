<?php

namespace App\Http\Controllers;

use App\Http\Requests\Nutritionist\StoreGoalRequest;
use App\Models\MealLog;
use App\Models\User;
use App\Services\PushNotificationService;
use App\Services\ZoneEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class PatientGoalController extends Controller
{
    /**
     * Goals are versioned: a revision deactivates the previous row so the
     * history (and the zones computed with it) stay auditable.
     */
    public function store(StoreGoalRequest $request, User $patient, PushNotificationService $push, ZoneEngine $zones): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($patient, $data, $request) {
            $patient->goals()->where('is_active', true)->update(['is_active' => false]);
            $patient->goals()->create($data + [
                'set_by' => $request->user()->id,
                'is_active' => true,
                'effective_from' => $data['effective_from'] ?? today(),
            ]);
        });

        // Re-evaluate today's meals so the app reflects the new targets immediately.
        $patient->load(['activeGoal', 'patientProfile']);
        MealLog::where('patient_id', $patient->id)->whereDate('logged_at', today())->get()->each(function (MealLog $m) use ($zones, $patient) {
            $e = $zones->evaluate($m->only(['calories', 'protein_g', 'carbs_g', 'fat_g']), $m->meal_type, $patient->activeGoal, $patient->patientProfile->allergyKeywords(), $m->items, $m->title);
            $m->update(['zone' => $e['zone'], 'zone_reasons' => $e['reasons']]);
        });

        $push->send($patient, 'Your goals were updated', "{$request->user()->name} updated your daily target to {$data['calories']} kcal. Open the app to see your meal targets.", 'goal_update', $request->user());

        return back()->with('success', 'Goals saved and sent to the patient.');
    }
}
