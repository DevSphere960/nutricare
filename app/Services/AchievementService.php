<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Unlocks system achievements from the patient's history. Every rule is a pure
 * function of the intelligence snapshot so results are reproducible.
 */
class AchievementService
{
    public const CATALOG = [
        'first_plate' => ['First Plate', 'Logged the first meal in the app.', 'utensils', 'emerald'],
        'streak_7' => ['7-Day Logging Streak', 'Logged meals seven days in a row.', 'flame', 'amber'],
        'streak_30' => ['30-Day Logging Streak', 'Logged meals thirty days in a row.', 'flame', 'rose'],
        'protein_target' => ['Protein Target Hit', 'Reached the daily protein goal on 5 of the last 7 days.', 'dumbbell', 'sky'],
        'hydration_master' => ['Hydration Master', 'Met the water goal seven days in a row.', 'droplet', 'cyan'],
        'green_week' => ['Green Week', 'At least 80% of meals in the green zone over 7 days (min. 14 meals).', 'leaf', 'emerald'],
        'macro_master' => ['Macro Master', 'Adherence index of 85 or higher.', 'target', 'violet'],
        'weight_milestone' => ['First 2 kg', 'Moved 2 kg toward the target weight.', 'trending-down', 'teal'],
    ];

    public function __construct(
        private NutritionIntelligenceService $intel,
        private PushNotificationService $push,
    ) {}

    public function ensureCatalog(): void
    {
        foreach (self::CATALOG as $code => [$name, $desc, $icon, $color]) {
            Achievement::updateOrCreate(['code' => $code], [
                'name' => $name, 'description' => $desc, 'icon' => $icon, 'color' => $color, 'type' => 'system',
            ]);
        }
    }

    /** @return array<int,string> codes that are earned according to the rules */
    public function earnedCodes(User $patient, ?array $snap = null): array
    {
        $snap ??= $this->intel->snapshot($patient);
        $goal = $snap['goal'];
        $series = $snap['series'];
        $last7 = array_slice($series, -7);
        $adherence = $this->intel->adherence($snap);
        $codes = [];

        if ($patient->meals()->exists()) {
            $codes[] = 'first_plate';
        }

        $longest = $this->longestRun($series, fn ($d) => $d['meals'] > 0);
        if ($longest >= 7) {
            $codes[] = 'streak_7';
        }
        if ($longest >= 30) {
            $codes[] = 'streak_30';
        }

        if ($goal) {
            if (count(array_filter($last7, fn ($d) => $d['protein_g'] >= $goal->protein_g)) >= 5) {
                $codes[] = 'protein_target';
            }
            if ($this->longestRun($series, fn ($d) => $d['water_ml'] >= $goal->water_ml) >= 7) {
                $codes[] = 'hydration_master';
            }
            $meals = array_sum(array_column($last7, 'meals'));
            $green = array_sum(array_column($last7, 'green'));
            if ($meals >= 14 && $green / $meals >= 0.8) {
                $codes[] = 'green_week';
            }
            if (($adherence['score'] ?? 0) >= 85) {
                $codes[] = 'macro_master';
            }
        }

        $p = $snap['profile'];
        if ($p && $p->starting_weight_kg != $p->target_weight_kg) {
            $direction = $p->target_weight_kg < $p->starting_weight_kg ? 1 : -1;
            if (($p->starting_weight_kg - $p->current_weight_kg) * $direction >= 2) {
                $codes[] = 'weight_milestone';
            }
        }

        return $codes;
    }

    /**
     * Award newly earned achievements and notify the patient.
     *
     * @return array<int, Achievement> newly unlocked
     */
    public function evaluate(User $patient, bool $notify = true): array
    {
        $this->ensureCatalogOnce();
        $earned = $this->earnedCodes($patient);
        $have = $patient->achievements()->pluck('code')->all();
        $new = array_diff($earned, $have);
        if (! $new) {
            return [];
        }

        $achievements = Achievement::whereIn('code', $new)->get();
        foreach ($achievements as $a) {
            $patient->achievements()->attach($a->id, ['awarded_at' => now()]);
            if ($notify) {
                $this->push->send($patient, "Achievement unlocked: {$a->name}", $a->description, 'achievements', null, ['achievement_code' => $a->code]);
            }
        }

        return $achievements->all();
    }

    /** A nutritionist-created recognition badge. */
    public function grantCustom(User $patient, User $nutritionist, string $name, string $description, string $icon, string $color, ?string $note): Achievement
    {
        return DB::transaction(function () use ($patient, $nutritionist, $name, $description, $icon, $color, $note) {
            $a = Achievement::create([
                'code' => 'custom_'.Str::lower(Str::random(12)),
                'name' => $name,
                'description' => $description,
                'icon' => $icon,
                'color' => $color,
                'type' => 'custom',
                'created_by' => $nutritionist->id,
            ]);
            $patient->achievements()->attach($a->id, ['awarded_by' => $nutritionist->id, 'note' => $note, 'awarded_at' => now()]);
            $this->push->send($patient, "New badge from {$nutritionist->name}", "{$name}: {$description}", 'achievements', $nutritionist, ['achievement_code' => $a->code]);

            return $a;
        });
    }

    private function longestRun(array $series, callable $pred): int
    {
        $run = $best = 0;
        foreach ($series as $d) {
            $run = $pred($d) ? $run + 1 : 0;
            $best = max($best, $run);
        }

        return $best;
    }

    private static bool $catalogChecked = false;

    private function ensureCatalogOnce(): void
    {
        if (! self::$catalogChecked) {
            if (Achievement::where('type', 'system')->count() < count(self::CATALOG)) {
                $this->ensureCatalog();
            }
            self::$catalogChecked = true;
        }
    }
}
