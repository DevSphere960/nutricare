<?php

namespace App\Services;

/**
 * Shows ZoneEngine reasons in the language of the QR menu. The engine (shared with the
 * nutrition module) keeps writing English, and stored meals keep the English text; only
 * what the menu displays is translated. Unknown sentences pass through unchanged.
 */
class ZoneReasonTranslator
{
    /**
     * @param  array<int, string>  $reasons
     * @return array<int, string>
     */
    public function translate(array $reasons, string $locale): array
    {
        if ($locale === 'en') {
            return $reasons;
        }

        return array_map(fn (string $reason) => $this->one($reason, $locale), $reasons);
    }

    private function one(string $reason, string $locale): string
    {
        $t = fn (string $key, array $params = []) => __("menu.reasons.{$key}", $params, $locale);

        return match (true) {
            (bool) preg_match('/^Energy is (\d+)% of the (\w+) target \(([\d.]+) kcal\)\.$/', $reason, $m) => $t('energy', ['pct' => $m[1], 'meal' => $t('meal_'.$m[2]), 'kcal' => $m[3]]),
            (bool) preg_match('/^(Carbohydrate|Fat) is (\d+)% of the meal limit \(([\d.]+) g\)\.$/', $reason, $m) => $t('limit', ['nutrient' => $t(strtolower($m[1])), 'pct' => $m[2], 'g' => $m[3]]),
            (bool) preg_match('/^Protein is low for this plate \((\d+)% of ([\d.]+) g\)\.$/', $reason, $m) => $t('protein', ['pct' => $m[1], 'g' => $m[2]]),
            (bool) preg_match('/^Contains an excluded food: (.+)\.$/', $reason, $m) => $t('excluded', ['list' => $this->allergenNames($m[1], $locale)]),
            $reason === 'Within the meal target set by your nutritionist.' => $t('within'),
            $reason === 'No goals set yet; zone not evaluated.' => $t('no_goals'),
            default => $reason,
        };
    }

    /** Replaces allergen engine tokens ("milk (incl. lactose)") with their names in this language. */
    private function allergenNames(string $list, string $locale): string
    {
        $names = [];
        foreach (config('menu.allergens') as $allergen) {
            $names[mb_strtolower($allergen['en'])] = $allergen[$locale] ?? $allergen['en'];
        }

        return collect(explode(', ', $list))->map(fn (string $word) => $names[$word] ?? $word)->implode(', ');
    }
}
