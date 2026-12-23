<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateProfileRequest;
use App\Http\Resources\PatientProfileResource;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Group('Profile', 'The patient\'s own details, body measurements and the nutritionist they are assigned to.', weight: 2)]
class ProfileController extends Controller
{
    /**
     * Get Profile.
     *
     * Includes the nutritionist the patient is assigned to.
     */
    public function show(Request $request): PatientProfileResource
    {
        return new PatientProfileResource($request->user()->load('patientProfile.nutritionist.nutritionistProfile'));
    }

    /**
     * Update Profile.
     *
     * Send as multipart/form-data when uploading an avatar (use `_method=PUT` with POST).
     */
    public function update(UpdateProfileRequest $request): PatientProfileResource
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $user) {
            $user->fill($request->safe()->only(['name', 'phone']));
            if ($request->hasFile('avatar')) {
                if ($user->avatar_path) {
                    Storage::disk('public')->delete($user->avatar_path);
                }
                $user->avatar_path = $request->file('avatar')->store("avatars/{$user->id}", 'public');
            }
            $user->save();

            $profile = $user->patientProfile;
            $profile->fill($request->safe()->only(['current_weight_kg', 'activity_level']))->save();
            if ($request->filled('current_weight_kg')) {
                $user->weightEntries()->updateOrCreate(['recorded_on' => today()->toDateString()], ['weight_kg' => $request->input('current_weight_kg')]);
            }
        });

        return new PatientProfileResource($user->fresh()->load('patientProfile.nutritionist.nutritionistProfile'));
    }
}
