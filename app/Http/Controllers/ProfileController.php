<?php

namespace App\Http\Controllers;

use App\Http\Requests\Nutritionist\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    private const DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    public function edit(Request $request): Response
    {
        $user = $request->user()->load('nutritionistProfile');
        $p = $user->nutritionistProfile;

        $hours = collect($p?->consultation_hours ?? [])->keyBy('day');

        return Inertia::render('Profile/Edit', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar_url' => $user->avatar_url,
                'initials' => $user->initials,
                'role' => $user->role,
                'title' => $p?->title,
                'license_number' => $p?->license_number,
                'specialization' => $p?->specialization,
                'specializations' => $p?->specializations ?? [],
                'bio' => $p?->bio,
                'clinic_name' => $p?->clinic_name,
                'clinic_address' => $p?->clinic_address,
                'qualifications' => $p?->qualifications ?? [],
                'consultation_hours' => collect(self::DAYS)->map(fn ($d) => $hours->get($d, ['day' => $d, 'enabled' => false, 'from' => '09:00', 'to' => '17:00']))->values(),
                'password_changed_at' => $user->password_changed_at?->toIso8601String(),
            ],
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data) {
            $user->update(['name' => $data['name'], 'phone' => $data['phone'] ?? null]);
            if ($user->isNutritionist()) {
                $user->nutritionistProfile()->update(collect($data)->only([
                    'title', 'specialization', 'bio', 'clinic_name', 'clinic_address', 'specializations', 'qualifications', 'consultation_hours',
                ])->map(fn ($v) => is_array($v) ? json_encode(array_values($v)) : $v)->all());
            }
        });

        return back()->with('success', 'Profile saved.');
    }

    public function avatar(Request $request): RedirectResponse
    {
        $request->validate(['avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:min_width=96,min_height=96']]);
        $user = $request->user();
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }
        $user->update(['avatar_path' => $request->file('avatar')->store("avatars/{$user->id}", 'public')]);

        return back()->with('success', 'Photo updated.');
    }

    public function removeAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);
        }

        return back()->with('success', 'Photo removed.');
    }
}
