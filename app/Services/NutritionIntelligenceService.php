<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\MealLog;
use App\Models\PatientGoal;
use App\Models\User;
use App\Models\WaterLog;
use App\Models\WeightEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Deterministic, explainable clinical intelligence.
 *
 *  1. Adherence & Performance Index (0-100)    -> adherence()
 *  2. Anomaly & trend detection                -> anomalies()
 *  3. Adaptive macro & goal recommendations    -> recommendation()
 *
 * Every formula and constant is documented in docs/AI_AND_RULE_ENGINE.md.
 * All public methods work on a "snapshot": the patient's daily series built from
 * one batch of queries, so the dashboard can score many patients cheaply.
 */
class NutritionIntelligenceService
{
    /* ---------------------------------------------------------------- weights */
    public const W_CALORIE = 0.30;
    public const W_PROTEIN = 0.20;
    public const W_MACRO = 0.15;
    public const W_HYDRATION = 0.15;
    public const W_LOGGING = 0.20;

    public const WINDOW_DAYS = 14;     // scoring window W
    public const DECAY = 0.85;         // lambda in w_d = lambda^age
    public const STREAK_CAP = 14;      // streak saturates at 14 days
    public const MIN_MEALS_FOR_LOGGED_DAY = 2;

    /* ------------------------------------------------------------- thresholds */
    public const PROTEIN_DEFICIT_RATIO = 0.80;
    public const PROTEIN_DEFICIT_DAYS = 5;
    public const WEEKEND_SPIKE_RATIO = 0.15;
    public const WEEKEND_SPIKE_KCAL = 200;
    public const DROP_OFF_HOURS = 48;
    public const DROP_OFF_RATE = 0.50;
    public const BREACH_RATIO = 1.10;
    public const BREACH_DAYS = 3;
    public const RED_MEALS_WEEK = 3;
    public const HYDRATION_LOW_RATIO = 0.60;
    public const PLATEAU_SLOPE = 0.10;  // kg / week
    public const PLATEAU_MIN_DAYS = 14;

    /* -------------------------------------------------------- recommendations */
    public const KCAL_PER_KG = 7700;
    public const MAX_STEP_KCAL = 250;
    public const VELOCITY_TOLERANCE = 0.15; // kg / week
    public const ADHERENCE_GATE = 60;
    public const PROTEIN_G_PER_KG = 1.2;
    public const PROTEIN_G_PER_KG_MAX = 2.0;
    public const FAT_ENERGY_SHARE = 0.28;

    public function __construct(private ?CarbonImmutable $today = null)
    {
        $this->today = $today ?? CarbonImmutable::today();
    }

    public function today(): CarbonImmutable
    {
        return $this->today;
    }

    /* ====================================================================
     *  Snapshots
     * ==================================================================== */

    /**
     * Build snapshots for many patients with a fixed number of queries.
     *
     * @param  Collection<int, User>  $patients  (with patientProfile + activeGoal loaded)
     * @return Collection<int, array> keyed by patient id
     */
    public function snapshots(Collection $patients, int $days = 35): Collection
    {
        $ids = $patients->pluck('id')->all();
        if (! $ids) {
            return collect();
        }
        $from = $this->today->subDays($days - 1)->startOfDay();

        $meals = MealLog::query()
            ->whereIn('patient_id', $ids)
            ->where('logged_at', '>=', $from)
            ->get(['patient_id', 'meal_type', 'logged_at', 'calories', 'protein_g', 'carbs_g', 'fat_g', 'zone'])
            ->groupBy('patient_id');

        $water = WaterLog::query()
            ->whereIn('patient_id', $ids)
            ->where('logged_on', '>=', $from->toDateString())
            ->selectRaw('patient_id, logged_on, SUM(amount_ml) as total')
            ->groupBy('patient_id', 'logged_on')
            ->get()
            ->groupBy('patient_id');

        $weights = WeightEntry::query()
            ->whereIn('patient_id', $ids)
            ->where('recorded_on', '>=', $this->today->subDays(56)->toDateString())
            ->orderBy('recorded_on')
            ->get(['patient_id', 'recorded_on', 'weight_kg'])
            ->groupBy('patient_id');

        $activity = ActivityLog::query()
            ->whereIn('patient_id', $ids)
            ->where('performed_on', '>=', $this->today->subDays(6)->toDateString())
            ->selectRaw('patient_id, COUNT(DISTINCT performed_on) as days')
            ->groupBy('patient_id')
            ->pluck('days', 'patient_id');

        $lastMeal = MealLog::query()
            ->whereIn('patient_id', $ids)
            ->selectRaw('patient_id, MAX(logged_at) as last_at')
            ->groupBy('patient_id')
            ->pluck('last_at', 'patient_id');

        return $patients->mapWithKeys(fn (User $p) => [$p->id => $this->buildSnapshot(
            $p,
            $p->activeGoal,
            $meals->get($p->id, collect()),
            $water->get($p->id, collect()),
            $weights->get($p->id, collect()),
            (int) ($activity[$p->id] ?? 0),
            $lastMeal[$p->id] ?? null,
            $days,
        )]);
    }

    public function snapshot(User $patient, int $days = 35): array
    {
        $patient->loadMissing(['patientProfile', 'activeGoal']);

        return $this->snapshots(collect([$patient]), $days)->get($patient->id);
    }

    private function buildSnapshot(User $p, ?PatientGoal $goal, Collection $meals, Collection $water, Collection $weights, int $activeDays, $lastMealAt, int $days): array
    {
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = $this->today->subDays($i)->toDateString();
            $series[$d] = ['date' => $d, 'calories' => 0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0, 'water_ml' => 0, 'meals' => 0, 'green' => 0, 'yellow' => 0, 'red' => 0];
        }
        foreach ($meals as $m) {
            $d = $m->logged_at->toDateString();
            if (! isset($series[$d])) {
                continue;
            }
            $series[$d]['calories'] += $m->calories;
            $series[$d]['protein_g'] += $m->protein_g;
            $series[$d]['carbs_g'] += $m->carbs_g;
            $series[$d]['fat_g'] += $m->fat_g;
            $series[$d]['meals']++;
            $series[$d][$m->zone]++;
        }
        foreach ($water as $w) {
            $d = CarbonImmutable::parse($w->logged_on)->toDateString();
            if (isset($series[$d])) {
                $series[$d]['water_ml'] = (int) $w->total;
            }
        }

        return [
            'patient_id' => $p->id,
            'goal' => $goal,
            'profile' => $p->patientProfile,
            'series' => array_values($series),
            'weights' => $weights->map(fn ($w) => ['date' => $w->recorded_on->toDateString(), 'weight_kg' => (float) $w->weight_kg])->values()->all(),
            'active_days_7' => $activeDays,
            'last_meal_at' => $lastMealAt ? CarbonImmutable::parse($lastMealAt) : null,
        ];
    }

    /* ====================================================================
     *  1. Adherence & Performance Index
     * ==================================================================== */

    /**
     * A = 100 * (0.30 C + 0.20 P + 0.15 M + 0.15 H + 0.20 L)
     *
     * C, P, M, H are exponentially-weighted means over the last W days of
     * per-day sub-scores in [0, 1]; L blends the logging streak and the share
     * of days with at least two logged meals.
     */
    public function adherence(array $snap): array
    {
        $goal = $snap['goal'];
        $window = array_slice($snap['series'], -self::WINDOW_DAYS);
        $streak = $this->streak($snap['series']);

        if (! $goal) {
            return ['score' => null, 'band' => 'no_goal', 'components' => [], 'streak' => $streak, 'green_rate' => null, 'logged_days' => 0];
        }

        $sum = ['C' => 0, 'P' => 0, 'M' => 0, 'H' => 0];
        $wTotal = 0.0;
        $loggedDays = 0;
        $n = count($window);
        $zoneCounts = ['green' => 0, 'yellow' => 0, 'red' => 0];

        foreach ($window as $idx => $day) {
            $age = $n - 1 - $idx;               // 0 = today
            $w = self::DECAY ** $age;
            $wTotal += $w;

            $logged = $day['meals'] > 0;
            if ($day['meals'] >= self::MIN_MEALS_FOR_LOGGED_DAY) {
                $loggedDays++;
            }
            foreach ($zoneCounts as $z => $_) {
                $zoneCounts[$z] += $day[$z];
            }

            $c = $logged ? $this->calorieAccuracy($day['calories'], $goal->calories) : 0.0;
            $pr = $logged ? min(1.0, $day['protein_g'] / max(1, $goal->protein_g)) : 0.0;
            $m = $logged ? $this->macroDistribution($day, $goal) : 0.0;
            $h = min(1.0, $day['water_ml'] / max(1, $goal->water_ml));

            $sum['C'] += $w * $c;
            $sum['P'] += $w * $pr;
            $sum['M'] += $w * $m;
            $sum['H'] += $w * $h;
        }

        $C = $wTotal ? $sum['C'] / $wTotal : 0;
        $P = $wTotal ? $sum['P'] / $wTotal : 0;
        $M = $wTotal ? $sum['M'] / $wTotal : 0;
        $H = $wTotal ? $sum['H'] / $wTotal : 0;
        $L = 0.5 * min(1, $streak / self::STREAK_CAP) + 0.5 * ($loggedDays / max(1, $n));

        $score = 100 * (self::W_CALORIE * $C + self::W_PROTEIN * $P + self::W_MACRO * $M + self::W_HYDRATION * $H + self::W_LOGGING * $L);
        $score = (int) round(max(0, min(100, $score)));

        $totalMeals = array_sum($zoneCounts);

        return [
            'score' => $score,
            'band' => $this->band($score),
            'components' => [
                'calorie_accuracy' => round($C * 100),
                'protein_consistency' => round($P * 100),
                'macro_distribution' => round($M * 100),
                'hydration' => round($H * 100),
                'logging_consistency' => round($L * 100),
            ],
            'streak' => $streak,
            'logged_days' => $loggedDays,
            'zones' => $zoneCounts,
            'green_rate' => $totalMeals ? round($zoneCounts['green'] / $totalMeals * 100) : null,
        ];
    }

    /** C_d = max(0, 1 - |E_d - G| / G) */
    public function calorieAccuracy(float $actual, float $goal): float
    {
        return $goal > 0 ? max(0.0, 1 - abs($actual - $goal) / $goal) : 0.0;
    }

    /**
     * M_d = 1 - 0.5 * sum_k |s_k - t_k|  (k in protein, carbs, fat),
     * where s_k is the share of energy from macro k (4/4/9 kcal per g)
     * and t_k the share implied by the goals. Total-variation distance.
     */
    public function macroDistribution(array $day, PatientGoal $goal): float
    {
        $actual = [$day['protein_g'] * 4, $day['carbs_g'] * 4, $day['fat_g'] * 9];
        $target = [$goal->protein_g * 4, $goal->carbs_g * 4, $goal->fat_g * 9];
        $sa = array_sum($actual);
        $st = array_sum($target);
        if ($sa <= 0 || $st <= 0) {
            return 0.0;
        }
        $tv = 0.0;
        foreach ($actual as $i => $a) {
            $tv += abs($a / $sa - $target[$i] / $st);
        }

        return max(0.0, 1 - 0.5 * $tv);
    }

    /** Consecutive days with at least one meal, ending today (or yesterday if today is still empty). */
    public function streak(array $series): int
    {
        $days = array_reverse($series);
        $start = ($days[0]['meals'] ?? 0) > 0 ? 0 : 1;
        $streak = 0;
        for ($i = $start; $i < count($days); $i++) {
            if ($days[$i]['meals'] > 0) {
                $streak++;
            } else {
                break;
            }
        }

        return $streak;
    }

    public function band(?int $score): string
    {
        return match (true) {
            $score === null => 'no_goal',
            $score >= 80 => 'excellent',
            $score >= 60 => 'on_track',
            $score >= 40 => 'needs_attention',
            default => 'at_risk',
        };
    }

    /* ====================================================================
     *  2. Anomaly & trend detection
     * ==================================================================== */

    /** @return array<int, array{code:string, severity:string, title:string, detail:string}> */
    public function anomalies(array $snap): array
    {
        $out = [];
        $goal = $snap['goal'];
        $series = $snap['series'];
        $now = CarbonImmutable::now();

        // a) Logging drop-off: hard rule (> 48 h) and soft rule (rate halves)
        $last = $snap['last_meal_at'];
        if (! $last || $last->diffInHours($now) > self::DROP_OFF_HOURS) {
            $hours = $last ? (int) $last->diffInHours($now) : null;
            $out[] = [
                'code' => 'missed_logs',
                'severity' => 'high',
                'title' => 'No Meals Logged for Over 48 Hours',
                'detail' => $hours ? "Last meal was logged {$hours} hours ago." : 'This patient has not logged any meals yet.',
            ];
        } else {
            $recent = array_slice($series, -7);
            $before = array_slice($series, -28, 21);
            $rRecent = array_sum(array_column($recent, 'meals')) / 7;
            $rBefore = count($before) ? array_sum(array_column($before, 'meals')) / count($before) : 0;
            if ($rBefore >= 1.5 && $rRecent < self::DROP_OFF_RATE * $rBefore) {
                $out[] = [
                    'code' => 'logging_drop',
                    'severity' => 'medium',
                    'title' => 'Logging Frequency Dropped',
                    'detail' => sprintf('%.1f meals/day this week vs %.1f over the previous three weeks.', $rRecent, $rBefore),
                ];
            }
        }

        if (! $goal) {
            return $out;
        }

        // b) Chronic protein deficit: longest run of logged days with P < 80 % of goal
        $run = 0;
        $maxRun = 0;
        foreach (array_slice($series, -14) as $d) {
            if ($d['meals'] === 0) {
                continue; // un-logged days neither break nor extend the run
            }
            if ($d['protein_g'] < self::PROTEIN_DEFICIT_RATIO * $goal->protein_g) {
                $run++;
                $maxRun = max($maxRun, $run);
            } else {
                $run = 0;
            }
        }
        if ($maxRun >= self::PROTEIN_DEFICIT_DAYS) {
            $out[] = [
                'code' => 'protein_deficit',
                'severity' => $maxRun >= 7 ? 'high' : 'medium',
                'title' => 'Chronic Protein Deficit',
                'detail' => "Protein stayed below 80% of the {$goal->protein_g} g goal on {$maxRun} consecutive logged days.",
            ];
        }

        // c) Weekend caloric spike (28-day window, logged days only)
        $wk = $we = [];
        foreach (array_slice($series, -28) as $d) {
            if ($d['meals'] < self::MIN_MEALS_FOR_LOGGED_DAY) {
                continue;
            }
            $dow = CarbonImmutable::parse($d['date'])->dayOfWeekIso;
            if ($dow >= 6) {
                $we[] = $d['calories'];
            } else {
                $wk[] = $d['calories'];
            }
        }
        if (count($we) >= 2 && count($wk) >= 4) {
            $mWe = array_sum($we) / count($we);
            $mWk = array_sum($wk) / count($wk);
            $diff = $mWe - $mWk;
            if ($diff > self::WEEKEND_SPIKE_KCAL && $diff > self::WEEKEND_SPIKE_RATIO * $mWk) {
                $out[] = [
                    'code' => 'weekend_spike',
                    'severity' => 'medium',
                    'title' => 'Weekend Calorie Spike',
                    'detail' => sprintf('Weekends average %d kcal vs %d kcal on weekdays (+%d%%).', $mWe, $mWk, round($diff / $mWk * 100)),
                ];
            }
        }

        // d) Calorie breaches in the last 7 days
        $last7 = array_slice($series, -7);
        $breaches = count(array_filter($last7, fn ($d) => $d['meals'] > 0 && $d['calories'] > self::BREACH_RATIO * $goal->calories));
        if ($breaches >= self::BREACH_DAYS) {
            $out[] = [
                'code' => 'calorie_breach',
                'severity' => $breaches >= 5 ? 'high' : 'medium',
                'title' => 'Repeated Calorie Overshoot',
                'detail' => "Daily energy exceeded 110% of {$goal->calories} kcal on {$breaches} of the last 7 days.",
            ];
        }

        // e) Red-zone meals
        $reds = array_sum(array_column($last7, 'red'));
        if ($reds >= self::RED_MEALS_WEEK) {
            $out[] = [
                'code' => 'red_meals',
                'severity' => 'medium',
                'title' => 'Frequent Red-Zone Meals',
                'detail' => "{$reds} meals were in the red zone this week.",
            ];
        }

        // f) Low hydration (5 of the last 7 days below 60 %)
        $lowWater = count(array_filter($last7, fn ($d) => $d['water_ml'] < self::HYDRATION_LOW_RATIO * $goal->water_ml));
        if ($lowWater >= 5) {
            $out[] = [
                'code' => 'low_hydration',
                'severity' => 'low',
                'title' => 'Low Hydration',
                'detail' => "Water intake was under 60% of {$goal->water_ml} ml on {$lowWater} of the last 7 days.",
            ];
        }

        // g) Weight plateau: OLS slope ~ 0 over >= 14 days while a change is targeted
        $trend = $this->weightTrend($snap['weights'], 21);
        if ($trend['points'] >= 4 && $trend['span_days'] >= self::PLATEAU_MIN_DAYS
            && abs($goal->weekly_weight_change_kg) >= 0.2 && abs($trend['slope_kg_per_week']) < self::PLATEAU_SLOPE) {
            $out[] = [
                'code' => 'plateau',
                'severity' => 'medium',
                'title' => 'Weight Plateau',
                'detail' => sprintf('Weight trend is %+.2f kg/week over %d days; the goal is %+.2f kg/week.', $trend['slope_kg_per_week'], $trend['span_days'], $goal->weekly_weight_change_kg),
            ];
        }

        return $out;
    }

    /**
     * Ordinary least squares slope of weight on time.
     * b = sum((t - t_bar)(w - w_bar)) / sum((t - t_bar)^2), reported per week.
     */
    public function weightTrend(array $weights, int $days = 21): array
    {
        $cut = $this->today->subDays($days)->toDateString();
        $pts = array_values(array_filter($weights, fn ($w) => $w['date'] >= $cut));
        $n = count($pts);
        if ($n < 2) {
            return ['slope_kg_per_week' => 0.0, 'points' => $n, 'span_days' => 0, 'r2' => null];
        }
        $t0 = CarbonImmutable::parse($pts[0]['date']);
        $xs = array_map(fn ($p) => $t0->diffInDays(CarbonImmutable::parse($p['date'])), $pts);
        $ys = array_column($pts, 'weight_kg');
        $mx = array_sum($xs) / $n;
        $my = array_sum($ys) / $n;
        $sxy = $sxx = $syy = 0.0;
        foreach ($xs as $i => $x) {
            $sxy += ($x - $mx) * ($ys[$i] - $my);
            $sxx += ($x - $mx) ** 2;
            $syy += ($ys[$i] - $my) ** 2;
        }
        $b = $sxx > 0 ? $sxy / $sxx : 0.0;
        $r2 = ($sxx > 0 && $syy > 0) ? ($sxy ** 2) / ($sxx * $syy) : null;

        return [
            'slope_kg_per_week' => round($b * 7, 3),
            'points' => $n,
            'span_days' => (int) end($xs),
            'r2' => $r2 !== null ? round($r2, 2) : null,
        ];
    }

    /* ====================================================================
     *  3. Adaptive macro & goal recommendations
     * ==================================================================== */

    public function recommendation(array $snap, ?array $adherence = null): array
    {
        $goal = $snap['goal'];
        $profile = $snap['profile'];
        if (! $goal || ! $profile) {
            return ['status' => 'no_goal', 'message' => 'Set daily and weekly goals first.'];
        }

        $adherence ??= $this->adherence($snap);
        $trend = $this->weightTrend($snap['weights'], 21);
        $target = (float) $goal->weekly_weight_change_kg;

        if ($trend['points'] < 3 || $trend['span_days'] < 10) {
            return [
                'status' => 'insufficient_data',
                'message' => 'At least three weight entries over 10+ days are needed to estimate weight velocity.',
                'velocity' => $trend,
                'target_velocity' => $target,
            ];
        }

        $v = $trend['slope_kg_per_week'];
        $delta = round($v - $target, 3);       // + means losing slower / gaining faster than planned
        $bmr = $this->bmr($profile);
        $floor = $profile->gender === 'male' ? 1500 : 1200;

        $base = [
            'velocity' => $trend,
            'target_velocity' => $target,
            'deviation' => $delta,
            'bmr' => (int) round($bmr),
            'tdee' => (int) round($bmr * $this->activityFactor($profile->activity_level)),
            'calorie_floor' => $floor,
            'current' => $goal->only(['calories', 'protein_g', 'carbs_g', 'fat_g']),
        ];

        if (abs($delta) <= self::VELOCITY_TOLERANCE) {
            return $base + [
                'status' => 'on_track',
                'message' => sprintf('Weight is changing at %+.2f kg/week, within ±%.2f of the %+.2f kg/week goal. Keep the current targets.', $v, self::VELOCITY_TOLERANCE, $target),
                'proposed' => null,
                'rationale' => [],
            ];
        }

        if (($adherence['score'] ?? 0) < self::ADHERENCE_GATE) {
            return $base + [
                'status' => 'adherence_first',
                'message' => "Progress is off target, but adherence is {$adherence['score']}/100. Work on adherence before changing the targets: the current plan is not yet being followed consistently.",
                'proposed' => null,
                'rationale' => [
                    'Changing targets while adherence is low would hide whether the plan itself works.',
                    'Suggested focus: '.$this->weakestComponent($adherence['components']).'.',
                ],
            ];
        }

        // Energy correction: Δkcal/day = -Δv * 7700 / 7, limited to ±250 per revision.
        $raw = -$delta * self::KCAL_PER_KG / 7;
        $step = (int) (round(max(-self::MAX_STEP_KCAL, min(self::MAX_STEP_KCAL, $raw)) / 10) * 10);
        $kcal = max($floor, $goal->calories + $step);
        if ($step < 0 && $kcal > $goal->calories) {
            $kcal = $goal->calories; // floor must never turn a reduction into an increase
        }
        if ($kcal === (int) $goal->calories) {
            return $base + [
                'status' => 'floor_reached',
                'message' => sprintf('Weight velocity is %+.2f kg/week vs a goal of %+.2f, but energy is already at the %d kcal safety floor. Consider increasing activity or revising the weekly goal.', $v, $target, $floor),
                'proposed' => null,
                'rationale' => ['Energy targets are never lowered below the safety floor automatically.'],
            ];
        }

        $refWeight = $target < 0 ? $profile->target_weight_kg : $profile->current_weight_kg;
        $protein = (int) round(min(self::PROTEIN_G_PER_KG_MAX * $refWeight, max($goal->protein_g, self::PROTEIN_G_PER_KG * $refWeight)));
        $fat = (int) round($kcal * self::FAT_ENERGY_SHARE / 9);
        $carbs = (int) max(50, round(($kcal - 4 * $protein - 9 * $fat) / 4));

        return $base + [
            'status' => 'adjust',
            'message' => sprintf('Weight velocity is %+.2f kg/week vs a goal of %+.2f. Suggest %s daily energy by %d kcal.', $v, $target, $kcal >= $goal->calories ? 'raising' : 'lowering', abs($kcal - $goal->calories)),
            'proposed' => ['calories' => $kcal, 'protein_g' => $protein, 'carbs_g' => $carbs, 'fat_g' => $fat],
            'rationale' => [
                sprintf('Raw energy correction: -(%+.2f) x 7700 / 7 = %+d kcal/day.', $delta, round($raw)),
                sprintf('Capped at ±%d kcal per revision for safety: %+d kcal/day.', self::MAX_STEP_KCAL, $step),
                sprintf('Safety floor: %d kcal (minimum for %s patients).', $floor, $profile->gender === 'male' ? 'male' : 'female/other'),
                ...($kcal < $bmr ? [sprintf('Note: the proposal is below the estimated resting energy expenditure (%d kcal); confirm clinically.', $bmr)] : []),
                sprintf('Protein kept at %.1f-%.1f g/kg of reference weight (%.1f kg).', self::PROTEIN_G_PER_KG, self::PROTEIN_G_PER_KG_MAX, $refWeight),
                sprintf('Fat set to %d%% of energy; carbohydrate fills the remainder.', self::FAT_ENERGY_SHARE * 100),
            ],
        ];
    }

    /** Mifflin-St Jeor resting energy expenditure. */
    public function bmr($profile): float
    {
        $base = 10 * $profile->current_weight_kg + 6.25 * $profile->height_cm - 5 * $profile->age;

        return $base + match ($profile->gender) {
            'male' => 5,
            'female' => -161,
            default => -78,
        };
    }

    public function activityFactor(?string $level): float
    {
        return match ($level) {
            'sedentary' => 1.2,
            'light' => 1.375,
            'moderate' => 1.55,
            'active' => 1.725,
            'very_active' => 1.9,
            default => 1.375,
        };
    }

    private function weakestComponent(array $components): string
    {
        $labels = [
            'calorie_accuracy' => 'calorie accuracy',
            'protein_consistency' => 'protein intake',
            'macro_distribution' => 'macro balance',
            'hydration' => 'hydration',
            'logging_consistency' => 'regular meal logging',
        ];
        asort($components);

        return $labels[array_key_first($components)] ?? 'meal logging';
    }

    /* ====================================================================
     *  Weekly goal progress
     * ==================================================================== */

    public function weeklyProgress(array $snap): array
    {
        $goal = $snap['goal'];
        $last7 = array_slice($snap['series'], -7);
        $meals = array_sum(array_column($last7, 'meals'));
        $green = array_sum(array_column($last7, 'green'));
        $trend = $this->weightTrend($snap['weights'], 21);

        return [
            'compliance' => $meals ? (int) round($green / $meals * 100) : 0,
            'compliance_target' => $goal?->weekly_compliance_target,
            'active_days' => $snap['active_days_7'],
            'active_days_target' => $goal?->active_days_target,
            'weight_velocity' => $trend['slope_kg_per_week'],
            'weight_velocity_target' => $goal?->weekly_weight_change_kg,
            'avg_calories' => (int) round(collect($last7)->where('meals', '>', 0)->avg('calories') ?? 0),
            'avg_water_ml' => (int) round(collect($last7)->avg('water_ml') ?? 0),
        ];
    }

    /* ====================================================================
     *  Convenience: full report for one patient
     * ==================================================================== */

    public function report(User $patient): array
    {
        $snap = $this->snapshot($patient);
        $adherence = $this->adherence($snap);

        return [
            'adherence' => $adherence,
            'anomalies' => $this->anomalies($snap),
            'recommendation' => $this->recommendation($snap, $adherence),
            'weekly' => $this->weeklyProgress($snap),
            'series' => $snap['series'],
            'weights' => $snap['weights'],
        ];
    }

    /** Leaderboard ordering key: adherence, then streak, then achievements. */
    public function rankKey(array $adherence, int $achievements): float
    {
        return ($adherence['score'] ?? 0) * 10000 + ($adherence['streak'] ?? 0) * 100 + $achievements;
    }
}
