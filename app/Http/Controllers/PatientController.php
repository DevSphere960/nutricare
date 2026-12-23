<?php

namespace App\Http\Controllers;

use App\Http\Requests\Nutritionist\StorePatientRequest;
use App\Models\Achievement;
use App\Models\Conversation;
use App\Models\MealLog;
use App\Models\User;
use App\Services\AccountService;
use App\Services\NutritionIntelligenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PatientController extends Controller
{
    public function __construct(private AccountService $accounts, private NutritionIntelligenceService $intel) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:80'],
            'band' => ['nullable', Rule::in(['excellent', 'on_track', 'needs_attention', 'at_risk', 'no_goal'])],
            'sort' => ['nullable', Rule::in(['name', 'score', 'streak', 'last_meal'])],
        ]);
        $me = $request->user();

        $patients = User::patientsOf($me->id)
            ->with(['patientProfile', 'activeGoal'])
            ->withCount('achievements')
            ->when($filters['search'] ?? null, function ($q, $s) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $s).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->get();

        $snaps = $this->intel->snapshots($patients);
        $rows = $patients->map(function (User $p) use ($snaps) {
            $snap = $snaps[$p->id];
            $a = $this->intel->adherence($snap);
            $pp = $p->patientProfile;

            return [
                'id' => $p->id,
                'name' => $p->name,
                'email' => $p->email,
                'initials' => $p->initials,
                'avatar_url' => $p->avatar_url,
                'status' => $p->status,
                'age' => $pp->age,
                'gender' => $pp->gender,
                'current_weight_kg' => $pp->current_weight_kg,
                'target_weight_kg' => $pp->target_weight_kg,
                'starting_weight_kg' => $pp->starting_weight_kg,
                'score' => $a['score'],
                'band' => $a['band'],
                'streak' => $a['streak'],
                'green_rate' => $a['green_rate'],
                'alerts' => count($this->intel->anomalies($snap)),
                'achievements' => $p->achievements_count,
                'last_meal_at' => $snap['last_meal_at']?->toIso8601String(),
                'must_change_password' => $p->must_change_password,
            ];
        });

        // Counts per status, for the filter buttons (respect the search box, not the status filter).
        $bandCounts = $rows->countBy('band')->put('all', $rows->count());

        if ($band = $filters['band'] ?? null) {
            $rows = $rows->where('band', $band);
        }
        $rows = match ($filters['sort'] ?? 'name') {
            'score' => $rows->sortByDesc('score'),
            'streak' => $rows->sortByDesc('streak'),
            'last_meal' => $rows->sortByDesc('last_meal_at'),
            default => $rows->sortBy('name'),
        };

        return Inertia::render('Patients/Index', [
            'filters' => (object) $filters,
            'patients' => $rows->values(),
            'bandCounts' => $bandCounts,
        ]);
    }

    public function store(StorePatientRequest $request): RedirectResponse
    {
        $patient = $this->accounts->createPatient($request->user(), $request->validated());

        return redirect()->route('patients.show', $patient)->with('success', "{$patient->name} was registered. Login details were emailed to {$patient->email}.");
    }

    public function show(Request $request, User $patient): Response
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'meal_type' => ['nullable', 'array'],
            'meal_type.*' => [Rule::in(MealLog::TYPES)],
            'zone' => ['nullable', 'array'],
            'zone.*' => [Rule::in(MealLog::ZONES)],
            'min_calories' => ['nullable', 'integer', 'min:0'],
            'max_calories' => ['nullable', 'integer', 'min:0'],
            'search' => ['nullable', 'string', 'max:80'],
            'tab' => ['nullable', Rule::in(['overview', 'goals', 'meals', 'achievements'])],
        ]);

        $patient->load(['patientProfile', 'activeGoal.setter']);
        $pp = $patient->patientProfile;
        $goal = $patient->activeGoal;

        return Inertia::render('Patients/Show', [
            'tab' => $filters['tab'] ?? 'overview',
            'filters' => (object) collect($filters)->except('tab')->all(),
            'patient' => [
                'id' => $patient->id,
                'name' => $patient->name,
                'email' => $patient->email,
                'phone' => $patient->phone,
                'initials' => $patient->initials,
                'avatar_url' => $patient->avatar_url,
                'status' => $patient->status,
                'must_change_password' => $patient->must_change_password,
                'created_at' => $patient->created_at->toIso8601String(),
                'last_login_at' => $patient->last_login_at?->toIso8601String(),
                'profile' => [
                    'age' => $pp->age,
                    'gender' => $pp->gender,
                    'height_cm' => $pp->height_cm,
                    'starting_weight_kg' => $pp->starting_weight_kg,
                    'current_weight_kg' => $pp->current_weight_kg,
                    'target_weight_kg' => $pp->target_weight_kg,
                    'activity_level' => $pp->activity_level,
                    'allergies' => $pp->allergies,
                    'dietary_notes' => $pp->dietary_notes,
                    'bmi' => $pp->bmi(),
                ],
            ],
            'goal' => $goal ? $goal->toArray() + ['meal_targets' => $goal->mealTargets(), 'set_by_name' => $goal->setter?->name] : null,
            'goalHistory' => $patient->goals()->with('setter:id,name')->orderByDesc('effective_from')->orderByDesc('id')->limit(12)->get()
                ->map(fn ($g) => $g->only(['id', 'calories', 'protein_g', 'carbs_g', 'fat_g', 'water_ml', 'weekly_weight_change_kg', 'active_days_target', 'weekly_compliance_target', 'is_active', 'notes']) + [
                    'effective_from' => $g->effective_from->toDateString(), 'set_by' => $g->setter?->name,
                ]),
            'insights' => Inertia::defer(fn () => $this->intel->report($patient)),
            'recentMeals' => $patient->meals()->latest('logged_at')->limit(6)->get(),
            'meals' => fn () => $patient->meals()->with('restaurant:id,name')->filter($filters)->latest('logged_at')->paginate(15)->withQueryString(),
            'mealTotals' => fn () => $patient->meals()->filter($filters)->selectRaw("COUNT(*) as n, AVG(calories) as avg_kcal, SUM(CASE WHEN zone = 'green' THEN 1 ELSE 0 END) as green, SUM(CASE WHEN zone = 'yellow' THEN 1 ELSE 0 END) as yellow, SUM(CASE WHEN zone = 'red' THEN 1 ELSE 0 END) as red")->first(),
            'achievements' => $patient->achievements()->orderByDesc('patient_achievements.awarded_at')->get()
                ->map(fn ($a) => $a->only(['id', 'code', 'name', 'description', 'icon', 'color', 'type']) + [
                    'awarded_at' => $a->pivot->awarded_at, 'note' => $a->pivot->note, 'awarded_by' => $a->pivot->awarded_by,
                ]),
            'lockedAchievements' => Achievement::where('type', 'system')->whereNotIn('id', $patient->achievements()->select('achievements.id'))->get(['id', 'code', 'name', 'description', 'icon', 'color']),
            'conversationId' => Conversation::forPatient($patient)->id,
        ]);
    }

    public function update(StorePatientRequest $request, User $patient): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($patient, $data) {
            $patient->update(collect($data)->only(['name', 'email', 'phone'])->all());
            $patient->patientProfile->update(collect($data)->only(['age', 'gender', 'height_cm', 'current_weight_kg', 'target_weight_kg', 'activity_level', 'allergies', 'dietary_notes'])->all());
        });

        return back()->with('success', 'Patient details saved.');
    }

    public function toggleStatus(User $patient): RedirectResponse
    {
        $patient->update(['status' => $patient->status === 'active' ? 'suspended' : 'active']);
        if ($patient->status === 'suspended') {
            $patient->tokens()->delete();
        }

        return back()->with('success', $patient->status === 'active' ? 'App access restored.' : 'App access suspended; all mobile sessions were signed out.');
    }

    public function resendCredentials(Request $request, User $patient): RedirectResponse
    {
        $this->accounts->resendCredentials($patient, $request->user());

        return back()->with('success', "A new temporary password was emailed to {$patient->email}.");
    }
}
