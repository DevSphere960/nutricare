<?php

namespace App\Services;

/**
 * Links a patient's free-text allergy notes ("süt alerjisi", "walnuts", "çölyak") to the
 * 14 EU/TGK allergen codes, so that dishes declared with those codes can be flagged.
 *
 * A note matches a code when one of its words starts with one of the code's match words
 * (config/menu.php), in Turkish or English. Matching is deliberately generous: a false
 * alarm is safer than a missed allergen.
 */
class AllergenMatcher
{
    /**
     * @param  array<int, string>  $keywords  lower-case allergy notes (PatientProfile::allergyKeywords())
     * @return array<int, string> allergen codes
     */
    public function codesFor(array $keywords): array
    {
        $codes = [];
        foreach (config('menu.allergens') as $code => $allergen) {
            foreach ($keywords as $keyword) {
                if ($this->mentions(mb_strtolower($keyword), $allergen['match'])) {
                    $codes[] = $code;
                    break;
                }
            }
        }

        return $codes;
    }

    /**
     * The phrase that stands for an allergen code in zone-engine input, e.g. "milk (incl. lactose)".
     * It is added both to a patient's keywords and to a dish's allergen list, so the unchanged
     * ZoneEngine can match them and quote it in its reason.
     */
    public function token(string $code): string
    {
        return mb_strtolower(config("menu.allergens.{$code}.en"));
    }

    /**
     * @param  array<int, string>  $keywords
     * @return array<int, string>
     */
    public function tokensFor(array $keywords): array
    {
        return array_map(fn (string $code) => $this->token($code), $this->codesFor($keywords));
    }

    /**
     * Everything a dish's allergen list should contain for matching: the engine token and
     * the Turkish and English names.
     *
     * @param  array<int, string>  $codes
     * @return array<int, string>
     */
    public function describe(array $codes): array
    {
        $words = [];
        foreach ($codes as $code) {
            $allergen = config("menu.allergens.{$code}");
            if ($allergen) {
                $words[] = $this->token($code);
                $words[] = mb_strtolower($allergen['tr']);
            }
        }

        return array_values(array_unique($words));
    }

    /** @param  array<int, string>  $matchWords */
    private function mentions(string $text, array $matchWords): bool
    {
        foreach ($matchWords as $word) {
            if (preg_match('/(^|[^\p{L}])'.preg_quote($word, '/').'/u', $text)) {
                return true;
            }
        }

        return false;
    }
}
