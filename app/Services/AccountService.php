<?php

namespace App\Services;

use App\Mail\NutritionistOnboardingMail;
use App\Mail\PatientWelcomeMail;
use App\Mail\RestaurantOnboardingMail;
use App\Models\Conversation;
use App\Models\PatientGoal;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AccountService
{
    public function temporaryPassword(): string
    {
        // 12 chars, letters + digits, no ambiguous symbols: easy to type on a phone.
        return Str::password(12, symbols: false);
    }

    public function createNutritionist(array $data): User
    {
        $password = $this->temporaryPassword();

        $user = DB::transaction(function () use ($data, $password) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $password,
                'role' => User::ROLE_NUTRITIONIST,
                'status' => $data['status'] ?? 'active',
                'must_change_password' => true,
            ]);
            $user->nutritionistProfile()->create([
                'license_number' => $data['license_number'],
                'specialization' => $data['specialization'],
                'title' => $data['title'] ?? null,
            ]);

            return $user;
        });

        Mail::to($user->email)->queue(new NutritionistOnboardingMail($user, $password));

        return $user;
    }

    /**
     * Creates a restaurant, its single dashboard login and a first QR code.
     *
     * @param  array<string, mixed>  $data  validated StoreRestaurantRequest data
     */
    public function createRestaurant(User $admin, array $data): Restaurant
    {
        $password = $this->temporaryPassword();

        $restaurant = DB::transaction(function () use ($admin, $data, $password) {
            $status = $data['status'] ?? 'active';
            $user = User::create([
                'name' => $data['contact_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $password,
                'role' => User::ROLE_RESTAURANT,
                'status' => $status,
                'locale' => $data['default_locale'] ?? 'tr',
                'must_change_password' => true,
            ]);

            $restaurant = $user->restaurant()->create([
                'name' => $data['name'],
                'cuisine' => $data['cuisine'] ?? null,
                'city' => $data['city'] ?? null,
                'address' => $data['address'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'],
                'default_locale' => $data['default_locale'] ?? 'tr',
                'status' => $status,
                'plan' => $data['plan'] ?? null,
                'plan_ends_at' => $data['plan_ends_at'] ?? null,
                'created_by' => $admin->id,
            ]);
            $restaurant->qrCodes()->create(['label' => __('menu.default_qr_label', [], $restaurant->default_locale)]);

            return $restaurant;
        });

        Mail::to($restaurant->user->email)->queue(new RestaurantOnboardingMail($restaurant->user, $restaurant, $password));

        return $restaurant;
    }

    public function createPatient(User $nutritionist, array $data): User
    {
        $password = $this->temporaryPassword();

        $patient = DB::transaction(function () use ($nutritionist, $data, $password) {
            $patient = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $password,
                'role' => User::ROLE_PATIENT,
                'status' => 'active',
                'must_change_password' => true,
            ]);
            $patient->patientProfile()->create([
                'nutritionist_id' => $nutritionist->id,
                'age' => $data['age'],
                'gender' => $data['gender'],
                'height_cm' => $data['height_cm'],
                'starting_weight_kg' => $data['current_weight_kg'],
                'current_weight_kg' => $data['current_weight_kg'],
                'target_weight_kg' => $data['target_weight_kg'],
                'activity_level' => $data['activity_level'] ?? 'light',
                'allergies' => $data['allergies'] ?? null,
                'dietary_notes' => $data['dietary_notes'] ?? null,
            ]);
            $patient->weightEntries()->create(['recorded_on' => today(), 'weight_kg' => $data['current_weight_kg']]);
            $patient->goals()->create($this->starterGoals($patient->patientProfile, $nutritionist));
            Conversation::forPatient($patient->load('patientProfile'));

            return $patient;
        });

        Mail::to($patient->email)->queue(new PatientWelcomeMail($patient, $nutritionist, $password));

        return $patient;
    }

    /** Re-issue a temporary password (e.g. patient lost the welcome email). */
    public function resendCredentials(User $user, ?User $by = null): void
    {
        $password = $this->temporaryPassword();
        $user->forceFill(['password' => $password, 'must_change_password' => true])->save();
        $user->tokens()->delete();

        if ($user->isPatient()) {
            Mail::to($user->email)->queue(new PatientWelcomeMail($user, $by ?? $user->patientProfile->nutritionist, $password));
        } elseif ($user->isRestaurant()) {
            Mail::to($user->email)->queue(new RestaurantOnboardingMail($user, $user->restaurant()->withTrashed()->firstOrFail(), $password));
        } else {
            Mail::to($user->email)->queue(new NutritionistOnboardingMail($user, $password));
        }
    }

    /** Evidence-based starting point the nutritionist can revise straight away. */
    public function starterGoals($profile, User $nutritionist): array
    {
        $intel = app(NutritionIntelligenceService::class);
        $tdee = $intel->bmr($profile) * $intel->activityFactor($profile->activity_level);
        $losing = $profile->target_weight_kg < $profile->current_weight_kg;
        $gaining = $profile->target_weight_kg > $profile->current_weight_kg;
        $kcal = (int) (round(($tdee + ($losing ? -500 : ($gaining ? 300 : 0))) / 50) * 50);
        $kcal = max($profile->gender === 'male' ? 1500 : 1200, $kcal);
        $protein = (int) round(1.2 * ($losing ? $profile->target_weight_kg : $profile->current_weight_kg));
        $fat = (int) round($kcal * 0.28 / 9);
        $carbs = (int) round(($kcal - $protein * 4 - $fat * 9) / 4);

        return [
            'set_by' => $nutritionist->id,
            'calories' => $kcal,
            'protein_g' => $protein,
            'carbs_g' => $carbs,
            'fat_g' => $fat,
            'water_ml' => (int) (round($profile->current_weight_kg * 33 / 100) * 100),
            'meal_split' => PatientGoal::DEFAULT_MEAL_SPLIT,
            'weekly_weight_change_kg' => $losing ? -0.5 : ($gaining ? 0.25 : 0),
            'active_days_target' => 4,
            'weekly_compliance_target' => 70,
            'notes' => 'Starter goals generated from Mifflin-St Jeor; review at the first consultation.',
            'is_active' => true,
            'effective_from' => today(),
        ];
    }
}
