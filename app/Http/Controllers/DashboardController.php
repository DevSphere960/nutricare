<?php

namespace App\Http\Controllers;

use App\Models\MealLog;
use App\Models\User;
use App\Services\NutritionIntelligenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, NutritionIntelligenceService $intel): Response
    {
        $me = $request->user();
        $patientIds = $me->assignedPatientProfiles()->pluck('user_id');

        return Inertia::render('Dashboard', [
            'counts' => [
                'patients' => $patientIds->count(),
                'meals_today' => MealLog::whereIn('patient_id', $patientIds)->whereDate('logged_at', today())->count(),
                'green_today' => MealLog::whereIn('patient_id', $patientIds)->whereDate('logged_at', today())->where('zone', 'green')->count(),
            ],
            'overview' => Inertia::defer(fn () => $this->overview($me, $intel)),
            'recentMeals' => MealLog::whereIn('patient_id', $patientIds)->with('patient:id,name')
                ->latest('logged_at')->limit(5)->get()
                ->map(fn ($m) => [
                    'id' => $m->id, 'patient_id' => $m->patient_id, 'patient' => $m->patient->name, 'title' => $m->title,
                    'meal_type' => $m->meal_type, 'calories' => $m->calories, 'zone' => $m->zone, 'logged_at' => $m->logged_at->toIso8601String(),
                ]),
            'recentAchievements' => DB::table('patient_achievements')
                ->join('achievements', 'achievements.id', '=', 'patient_achievements.achievement_id')
                ->join('users', 'users.id', '=', 'patient_achievements.patient_id')
                ->whereIn('patient_achievements.patient_id', $patientIds)
                ->orderByDesc('patient_achievements.awarded_at')
                ->limit(5)
                ->get(['users.id as patient_id', 'users.name as patient', 'achievements.name', 'achievements.icon', 'achievements.color', 'achievements.type', 'patient_achievements.awarded_at']),
        ]);
    }

    private function overview(User $me, NutritionIntelligenceService $intel): array
    {
        $patients = User::patientsOf($me->id)->with(['patientProfile', 'activeGoal'])->withCount('achievements')->get();
        $snaps = $intel->snapshots($patients);

        $rows = $patients->map(function (User $p) use ($snaps, $intel) {
            $snap = $snaps[$p->id];
            $a = $intel->adherence($snap);

            return [
                'id' => $p->id,
                'name' => $p->name,
                'initials' => $p->initials,
                'avatar_url' => $p->avatar_url,
                'status' => $p->status,
                'score' => $a['score'],
                'band' => $a['band'],
                'streak' => $a['streak'],
                'green_rate' => $a['green_rate'],
                'achievements' => $p->achievements_count,
                'anomalies' => $intel->anomalies($snap),
                'spark' => array_map(fn ($d) => $d['calories'], array_slice($snap['series'], -14)),
                'goal_kcal' => $snap['goal']?->calories,
                'last_meal_at' => $snap['last_meal_at']?->toIso8601String(),
                'rank' => $intel->rankKey($a, $p->achievements_count),
                'series' => array_slice($snap['series'], -14),
            ];
        });

        $scored = $rows->whereNotNull('score');

        return [
            'avg_adherence' => $scored->count() ? (int) round($scored->avg('score')) : null,
            'bands' => $rows->countBy('band'),
            'green_rate' => $this->greenRate($rows),
            'alerts' => $this->alerts($rows),
            'leaderboard' => $rows->sortByDesc('rank')->take(5)->values()->map(fn ($r) => collect($r)->except(['anomalies', 'series', 'rank']))->all(),
            'trend' => $this->trend($rows),
        ];
    }

    private function greenRate(Collection $rows): ?int
    {
        $green = $total = 0;
        foreach ($rows as $r) {
            foreach (array_slice($r['series'], -7) as $d) {
                $green += $d['green'];
                $total += $d['meals'];
            }
        }

        return $total ? (int) round($green / $total * 100) : null;
    }

    private function alerts(Collection $rows): array
    {
        $order = ['high' => 0, 'medium' => 1, 'low' => 2];

        return $rows->flatMap(fn ($r) => collect($r['anomalies'])->map(fn ($a) => $a + [
            'patient_id' => $r['id'], 'patient' => $r['name'], 'initials' => $r['initials'],
        ]))
            ->sortBy(fn ($a) => $order[$a['severity']] * 1000 + $a['patient_id'])
            ->values()
            ->all();
    }

    /** Average per-day share of green meals and logging coverage across all patients. */
    private function trend(Collection $rows): array
    {
        $days = [];
        foreach ($rows as $r) {
            foreach ($r['series'] as $d) {
                $days[$d['date']] ??= ['date' => $d['date'], 'meals' => 0, 'green' => 0, 'yellow' => 0, 'red' => 0, 'logged' => 0];
                $days[$d['date']]['meals'] += $d['meals'];
                $days[$d['date']]['green'] += $d['green'];
                $days[$d['date']]['yellow'] += $d['yellow'];
                $days[$d['date']]['red'] += $d['red'];
                $days[$d['date']]['logged'] += $d['meals'] > 0 ? 1 : 0;
            }
        }
        $n = max(1, $rows->count());

        return array_values(array_map(fn ($d) => $d + ['coverage' => (int) round($d['logged'] / $n * 100)], $days));
    }
}
