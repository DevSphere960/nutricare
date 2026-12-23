<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\RestaurantQrCode;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/**
 * Customer side of the QR menu, shared by the web menu and the mobile API:
 * token lookup, scan counting, personal zones and server-side plate totals.
 */
class QrMenuService
{
    public function __construct(
        private MenuPresenter $presenter,
        private ZoneEngine $zones,
        private AllergenMatcher $allergens,
        private ZoneReasonTranslator $reasons,
    ) {}

    /** The QR code behind a token, or 404 when the code or its restaurant is not live. */
    public function resolve(string $token): RestaurantQrCode
    {
        $code = RestaurantQrCode::where('token', $token)->where('is_active', true)->with('restaurant.user')->first();

        abort_unless($code && $code->restaurant?->isPublished() && $code->restaurant->user?->isActive(), 404);

        return $code;
    }

    /**
     * The whole menu for one restaurant. With a patient, every dish carries the zone it
     * would get as `$mealType` and any allergy alert.
     *
     * @return array{restaurant: array, categories: array, items: array, catalogue: array, vocabulary: array, meal_type: string|null}
     */
    public function menu(Restaurant $restaurant, string $locale, ?User $patient = null, ?string $mealType = null): array
    {
        $categories = $restaurant->categories()->where('is_active', true)->orderBy('sort_order')->get();
        // A sub-category of a hidden main category is hidden too.
        $categories = $categories->filter(fn ($c) => $c->parent_id === null || $categories->contains('id', $c->parent_id))->values();

        $items = $restaurant->items()
            ->where('is_available', true)
            ->whereIn('menu_category_id', $categories->pluck('id'))
            ->with('nutrients')
            ->orderBy('sort_order')
            ->get();

        $payload = $items->map(fn (MenuItem $item) => $this->presenter->item($item, $locale, $restaurant->show_prices));

        if ($patient) {
            $mealType ??= $this->mealTypeNow();
            $personal = $this->personalise($items, $patient, $mealType, $locale);
            $payload = $payload->map(fn (array $row) => $row + $personal[$row['id']]);
        }

        return [
            'restaurant' => $this->presenter->restaurant($restaurant, $locale),
            'categories' => $this->presenter->tree($categories, $items, $locale),
            'items' => $payload->values()->all(),
            'catalogue' => $this->presenter->catalogue($locale),
            'vocabulary' => $this->presenter->vocabulary($locale),
            'meal_type' => $patient ? $mealType : null,
        ];
    }

    /**
     * Zone and allergy alert of each dish for this patient, keyed by dish id.
     *
     * @param  Collection<int, MenuItem>  $items
     * @return array<int, array{zone: array{zone:string, reasons:array<int,string>}, allergy_alert: array<int,string>}>
     */
    public function personalise(Collection $items, User $patient, string $mealType, string $locale = 'en'): array
    {
        $patient->loadMissing(['activeGoal', 'patientProfile']);
        $keywords = $patient->patientProfile?->allergyKeywords() ?? [];
        $patientCodes = $this->allergens->codesFor($keywords);
        // Same inputs as MealLogService::log() for a QR basket, so the colour shown here is the zone the meal gets.
        $engineKeywords = [...$keywords, ...$this->allergens->tokensFor($keywords)];

        return $items->mapWithKeys(function (MenuItem $item) use ($patient, $mealType, $patientCodes, $engineKeywords, $locale) {
            $eval = $this->zones->evaluate(
                ['calories' => $item->energy_kcal, 'protein_g' => $item->protein_g, 'carbs_g' => $item->carbs_g, 'fat_g' => $item->fat_g],
                $mealType,
                $patient->activeGoal,
                $engineKeywords,
                [$this->snapshot($item, 1.0, 'tr')],
                $item->getTranslation('name', 'tr'),
            );

            return [$item->id => [
                'zone' => ['zone' => $eval['zone'], 'reasons' => $this->reasons->translate($eval['reasons'], $locale)],
                'allergy_alert' => array_values(array_intersect($item->allergens ?? [], $patientCodes)),
            ]];
        })->all();
    }

    /**
     * Server-side plate: sums the declared values of the chosen dishes. Whatever nutrient
     * numbers a client sends are ignored for menu dishes.
     *
     * @param  array<int, array{menu_item_id:int, quantity?:float|int|string|null}>  $lines
     * @return array<string, mixed> fields accepted by MealLogService::log()
     */
    public function basket(Restaurant $restaurant, array $lines, string $locale = 'tr'): array
    {
        $ids = collect($lines)->pluck('menu_item_id')->map(fn ($id) => (int) $id)->unique();
        $items = $restaurant->items()->where('is_available', true)->whereIn('id', $ids)->with('nutrients')->get()->keyBy('id');

        if ($items->count() !== $ids->count()) {
            throw ValidationException::withMessages(['items' => __('menu.basket_item_missing')]);
        }

        $totals = ['calories' => 0.0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0, 'fiber_g' => null, 'sodium_mg' => 0.0];
        $other = [];
        $snapshots = [];
        $names = [];

        foreach ($lines as $line) {
            $item = $items[(int) $line['menu_item_id']];
            $qty = (float) ($line['quantity'] ?? 1) ?: 1.0;

            $totals['calories'] += $item->energy_kcal * $qty;
            $totals['protein_g'] += $item->protein_g * $qty;
            $totals['carbs_g'] += $item->carbs_g * $qty;
            $totals['fat_g'] += $item->fat_g * $qty;
            $totals['sodium_mg'] += $item->sodium_mg * $qty;
            if ($item->fiber_g !== null) {
                $totals['fiber_g'] = ($totals['fiber_g'] ?? 0) + $item->fiber_g * $qty;
            }

            $other['FASAT'] = ($other['FASAT'] ?? 0) + $item->saturates_g * $qty;
            $other['SUGAR'] = ($other['SUGAR'] ?? 0) + $item->sugars_g * $qty;
            foreach ($item->nutrients as $nutrient) {
                $other[$nutrient->code] = ($other[$nutrient->code] ?? 0) + $nutrient->pivot->amount_per_serving * $qty;
            }

            $snapshots[] = $this->snapshot($item, $qty, $locale);
            $name = $item->getTranslation('name', $locale);
            $names[] = $qty == 1 ? $name : rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.').'× '.$name;
        }

        return [
            'restaurant_id' => $restaurant->id,
            'source' => 'qr_menu',
            'title' => mb_strimwidth(implode(', ', $names), 0, 160, '…'),
            'calories' => (int) round($totals['calories']),
            'protein_g' => round($totals['protein_g'], 1),
            'carbs_g' => round($totals['carbs_g'], 1),
            'fat_g' => round($totals['fat_g'], 1),
            'fiber_g' => $totals['fiber_g'] === null ? null : round($totals['fiber_g'], 1),
            'sodium_mg' => (int) round($totals['sodium_mg']),
            'micronutrients' => array_map(fn ($v) => round($v, 3), $other),
            'items' => $snapshots,
        ];
    }

    /**
     * Zone of a basket for this patient, computed with exactly the inputs MealLogService::log()
     * uses for a QR meal, so the preview always matches the saved result.
     *
     * @param  array<string, mixed>  $basket  result of basket()
     * @return array{zone:string, reasons:array<int,string>, ratios:array<string,float>, target:array}
     */
    public function evaluateBasket(User $patient, array $basket, string $mealType, string $locale = 'en'): array
    {
        $patient->loadMissing(['activeGoal', 'patientProfile']);
        $keywords = $patient->patientProfile?->allergyKeywords() ?? [];

        $eval = $this->zones->evaluate(
            ['calories' => $basket['calories'], 'protein_g' => $basket['protein_g'], 'carbs_g' => $basket['carbs_g'], 'fat_g' => $basket['fat_g']],
            $mealType,
            $patient->activeGoal,
            [...$keywords, ...$this->allergens->tokensFor($keywords)],
            $basket['items'],
            $basket['title'],
        );

        return ['reasons' => $this->reasons->translate($eval['reasons'], $locale)] + $eval;
    }

    /**
     * Records a menu opening, at most once per visitor and QR code within the dedupe window.
     */
    public function recordScan(RestaurantQrCode $code, string $channel, ?User $patient, string $locale, ?string $ip): void
    {
        $ipHash = $ip ? hash_hmac('sha256', $ip, (string) config('app.key')) : null;
        $visitor = $patient ? "p{$patient->id}" : ($ipHash ?? 'anon');

        if (! Cache::add("menu-scan:{$code->id}:{$visitor}", true, now()->addMinutes(config('menu.scan_dedupe_minutes')))) {
            return;
        }

        $code->restaurant->scanEvents()->create([
            'qr_code_id' => $code->id,
            'patient_id' => $patient?->id,
            'channel' => $channel,
            'locale' => $locale,
            'ip_hash' => $ipHash,
        ]);
        $code->forceFill(['scans_count' => $code->scans_count + 1, 'last_scanned_at' => now()])->save();
    }

    /** A sensible default meal for the time of day (clinic time zone). */
    public function mealTypeNow(): string
    {
        $hour = (int) now()->format('G');

        return match (true) {
            $hour >= 5 && $hour < 11 => 'breakfast',
            $hour >= 11 && $hour < 16 => 'lunch',
            $hour >= 18 && $hour < 23 => 'dinner',
            default => 'snack',
        };
    }

    /**
     * Dish as stored in meal_logs.items. `allergens` lists the engine tokens and Turkish
     * names of its declared allergens, so the zone engine can match a patient's notes.
     *
     * @return array<string, mixed>
     */
    private function snapshot(MenuItem $item, float $qty, string $locale): array
    {
        return [
            'menu_item_id' => $item->id,
            'name' => $item->getTranslation('name', $locale),
            'portion' => $item->getTranslation('serving_label', $locale) ?: rtrim(rtrim(number_format($item->serving_size_g, 1, '.', ''), '0'), '.').' g',
            'quantity' => $qty,
            'calories' => (int) round($item->energy_kcal * $qty),
            'protein_g' => round($item->protein_g * $qty, 1),
            'carbs_g' => round($item->carbs_g * $qty, 1),
            'fat_g' => round($item->fat_g * $qty, 1),
            'allergens' => $this->allergens->describe($item->allergens ?? []),
        ];
    }
}
