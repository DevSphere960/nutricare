<?php

namespace App\Services;

use App\Models\PatientGoal;

/**
 * Rule-based meal zone classifier (green / yellow / red).
 *
 * The meal target for meal m is the daily goal multiplied by the meal share s_m
 * (PatientGoal::meal_split). For every limited nutrient k we compute r_k = x_k / g_k
 * and map it to a zone; the meal zone is the worst nutrient zone.
 *
 *   energy      : r <= 1.05 green, r <= 1.20 yellow, otherwise red
 *   carbs, fat  : r <= 1.25 green, r <= 1.50 yellow, otherwise red
 *                 (macro limits are derived proportionally from the daily goal,
 *                 so single meals get a wider tolerance than energy)
 *   protein     : yellow when the meal already carries >= 75 % of its energy
 *                 target but protein is below 70 % of its target
 *   exclusions  : any item matching a recorded allergy is red
 *
 * The thresholds are deliberately rule-based (not learned) so that the dietitian
 * stays in control of what "green" means. See docs/AI_AND_RULE_ENGINE.md.
 */
class ZoneEngine
{
    public const ENERGY_GREEN = 1.05;
    public const ENERGY_YELLOW = 1.20;
    public const LIMIT_GREEN = 1.25;
    public const LIMIT_YELLOW = 1.50;
    public const PROTEIN_ENERGY_GATE = 0.75;
    public const PROTEIN_MIN_RATIO = 0.70;

    private const RANK = ['green' => 0, 'yellow' => 1, 'red' => 2];

    /**
     * @param  array{calories:int|float, protein_g:float, carbs_g:float, fat_g:float}  $meal
     * @param  array<int, string>  $allergyKeywords
     * @param  array<int, array>|null  $items
     * @return array{zone:string, reasons:array<int,string>, ratios:array<string,float>, target:array}
     */
    public function evaluate(array $meal, string $mealType, ?PatientGoal $goal, array $allergyKeywords = [], ?array $items = null, string $title = ''): array
    {
        if (! $goal) {
            return ['zone' => 'green', 'reasons' => ['No goals set yet; zone not evaluated.'], 'ratios' => [], 'target' => []];
        }

        $target = $goal->mealTargets()[$mealType] ?? $goal->mealTargets()['snack'];
        $ratio = fn (string $k) => $target[$k] > 0 ? round(((float) $meal[$k]) / $target[$k], 3) : 0.0;

        $ratios = [
            'calories' => $ratio('calories'),
            'protein_g' => $ratio('protein_g'),
            'carbs_g' => $ratio('carbs_g'),
            'fat_g' => $ratio('fat_g'),
        ];

        $zone = 'green';
        $reasons = [];

        $energyZone = $this->band($ratios['calories'], self::ENERGY_GREEN, self::ENERGY_YELLOW);
        if ($energyZone !== 'green') {
            $reasons[] = sprintf('Energy is %d%% of the %s target (%d kcal).', round($ratios['calories'] * 100), $mealType, $target['calories']);
        }
        $zone = $this->worst($zone, $energyZone);

        foreach (['carbs_g' => 'Carbohydrate', 'fat_g' => 'Fat'] as $key => $label) {
            $z = $this->band($ratios[$key], self::LIMIT_GREEN, self::LIMIT_YELLOW);
            if ($z !== 'green') {
                $reasons[] = sprintf('%s is %d%% of the meal limit (%s g).', $label, round($ratios[$key] * 100), $target[$key]);
            }
            $zone = $this->worst($zone, $z);
        }

        if ($ratios['calories'] >= self::PROTEIN_ENERGY_GATE && $ratios['protein_g'] < self::PROTEIN_MIN_RATIO) {
            $reasons[] = sprintf('Protein is low for this plate (%d%% of %s g).', round($ratios['protein_g'] * 100), $target['protein_g']);
            $zone = $this->worst($zone, 'yellow');
        }

        $matched = $this->allergenMatches($allergyKeywords, $items, $title);
        if ($matched) {
            $reasons[] = 'Contains an excluded food: '.implode(', ', $matched).'.';
            $zone = 'red';
        }

        if ($zone === 'green') {
            $reasons[] = 'Within the meal target set by your nutritionist.';
        }

        return ['zone' => $zone, 'reasons' => $reasons, 'ratios' => $ratios, 'target' => $target];
    }

    private function band(float $r, float $greenMax, float $yellowMax): string
    {
        return $r <= $greenMax ? 'green' : ($r <= $yellowMax ? 'yellow' : 'red');
    }

    private function worst(string $a, string $b): string
    {
        return self::RANK[$a] >= self::RANK[$b] ? $a : $b;
    }

    /** @return array<int,string> */
    private function allergenMatches(array $keywords, ?array $items, string $title): array
    {
        if (! $keywords) {
            return [];
        }
        $haystack = [mb_strtolower($title)];
        foreach ($items ?? [] as $item) {
            $haystack[] = mb_strtolower((string) ($item['name'] ?? ''));
            foreach ((array) ($item['allergens'] ?? []) as $a) {
                $haystack[] = mb_strtolower((string) $a);
            }
        }
        $text = implode(' | ', $haystack);

        return array_values(array_filter($keywords, fn ($k) => mb_strlen($k) >= 3 && str_contains($text, $k)));
    }
}
