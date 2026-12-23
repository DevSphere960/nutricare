<?php

namespace App\Services;

use App\Models\MealLog;
use App\Models\MenuItem;
use App\Models\Restaurant;

/** Figures shown on the admin restaurant page and the restaurant's own dashboard. */
class RestaurantInsights
{
    /** @return array<string, int|float> */
    public function summary(Restaurant $restaurant): array
    {
        $items = $restaurant->items()->get(['id', 'name', 'energy_kcal', 'protein_g', 'carbs_g', 'fat_g', 'fiber_g', 'is_available', 'image_path']);
        $since30 = now()->subDays(30);
        $scans = $restaurant->scanEvents()->where('created_at', '>=', $since30)->selectRaw('channel, COUNT(*) as c')->groupBy('channel')->pluck('c', 'channel');

        $missingEnglish = $items->filter(fn (MenuItem $i) => ! $i->getTranslationWithoutFallback('name', 'en'))->count();
        $energyWarnings = $items->filter(fn (MenuItem $i) => $i->hasEnergyWarning())->count();
        $complete = $items->filter(fn (MenuItem $i) => $i->getTranslationWithoutFallback('name', 'en') && ! $i->hasEnergyWarning())->count();

        return [
            'dishes' => $items->count(),
            'available' => $items->where('is_available', true)->count(),
            'with_photo' => $items->whereNotNull('image_path')->count(),
            'categories' => $restaurant->categories()->count(),
            'missing_english' => $missingEnglish,
            'energy_warnings' => $energyWarnings,
            'quality_pct' => $items->count() ? (int) round($complete / $items->count() * 100) : 0,
            'scans_7d' => $restaurant->scanEvents()->where('created_at', '>=', now()->subDays(7))->count(),
            'scans_30d' => (int) $scans->sum(),
            'scans_web_30d' => (int) ($scans['web'] ?? 0),
            'scans_app_30d' => (int) ($scans['app'] ?? 0),
            'meals_30d' => $restaurant->meals()->where('logged_at', '>=', $since30)->count(),
        ];
    }

    /** @return array<int, array{date:string, count:int}> */
    public function scansPerDay(Restaurant $restaurant, int $days = 14): array
    {
        $rows = $restaurant->scanEvents()
            ->where('created_at', '>=', today()->subDays($days - 1))
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd');

        return collect(range($days - 1, 0))->map(function (int $i) use ($rows) {
            $d = today()->subDays($i)->toDateString();

            return ['date' => $d, 'count' => (int) ($rows[$d] ?? 0)];
        })->all();
    }

    /**
     * Dishes most often logged by NutriCare patients in the last 30 days. Counts only: no patient is identified.
     *
     * @return array<int, array{id:int, name:string, count:int}>
     */
    public function topDishes(Restaurant $restaurant, string $locale, int $limit = 5): array
    {
        $counts = [];
        MealLog::where('restaurant_id', $restaurant->id)
            ->where('logged_at', '>=', now()->subDays(30))
            ->pluck('items')
            ->each(function ($items) use (&$counts) {
                foreach ((array) $items as $item) {
                    if (isset($item['menu_item_id'])) {
                        $counts[$item['menu_item_id']] = ($counts[$item['menu_item_id']] ?? 0) + 1;
                    }
                }
            });
        arsort($counts);
        $top = array_slice($counts, 0, $limit, true);
        $names = $restaurant->items()->withTrashed()->whereIn('id', array_keys($top))->get(['id', 'name'])->keyBy('id');

        return collect($top)->map(fn (int $count, int $id) => [
            'id' => $id,
            'name' => $names[$id]?->getTranslation('name', $locale) ?? '—',
            'count' => $count,
        ])->values()->all();
    }
}
