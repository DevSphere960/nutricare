<?php

namespace App\Http\Controllers;

use App\Http\Requests\Nutritionist\AwardBadgeRequest;
use App\Models\Achievement;
use App\Models\User;
use App\Services\AchievementService;
use Illuminate\Http\RedirectResponse;

class PatientAchievementController extends Controller
{
    public function store(AwardBadgeRequest $request, User $patient, AchievementService $service): RedirectResponse
    {
        $d = $request->validated();
        $service->grantCustom($patient, $request->user(), $d['name'], $d['description'], $d['icon'], $d['color'], $d['note'] ?? null);

        return back()->with('success', "Badge \"{$d['name']}\" awarded to {$patient->name}.");
    }

    /** Revoke a custom badge this nutritionist granted. */
    public function destroy(User $patient, Achievement $achievement): RedirectResponse
    {
        abort_unless($achievement->type === 'custom' && $achievement->created_by === request()->user()->id, 403);
        $patient->achievements()->detach($achievement->id);
        $achievement->delete();

        return back()->with('success', 'Badge removed.');
    }
}
