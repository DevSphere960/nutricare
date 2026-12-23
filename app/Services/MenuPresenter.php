<?php

namespace App\Services;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Nutrient;
use App\Models\Restaurant;
use Illuminate\Support\Collection;

/**
 * Turns restaurants, categories and dishes into the arrays sent to the web QR menu,
 * the mobile API and the dashboards. Values are raw (unrounded) per serving; the
 * clients format them following the EU/TGK rounding guidance.
 */
class MenuPresenter
{
    /**
     * @return array<int, array{code:string, name:string, unit:string, group:string, nrv:float|null, nrv_codex:float|null, mandatory:bool, column:string|null}>
     */
    public function catalogue(string $locale): array
    {
        return Nutrient::catalogue()->map(fn (Nutrient $n) => [
            'code' => $n->code,
            'name' => $n->getTranslation('name', $locale),
            'unit' => $n->unit,
            'group' => $n->group,
            'nrv' => $n->nrv_eu,
            'nrv_codex' => $n->nrv_codex,
            'mandatory' => $n->is_mandatory,
            'column' => $n->column,
        ])->values()->all();
    }

    /**
     * Allergen, dietary tag and data-source names in the given language.
     *
     * @return array{allergens: array<string,string>, tags: array<string,string>, sources: array<string,string>}
     */
    public function vocabulary(string $locale): array
    {
        $pick = fn (array $list) => collect($list)->map(fn (array $v) => $v[$locale] ?? $v['tr'])->all();

        return [
            'allergens' => $pick(config('menu.allergens')),
            'tags' => $pick(config('menu.dietary_tags')),
            'sources' => $pick(config('menu.nutrition_sources')),
        ];
    }

    /** @return array<string, mixed> */
    public function restaurant(Restaurant $restaurant, string $locale): array
    {
        return [
            'id' => $restaurant->id,
            'name' => $restaurant->name,
            'description' => $restaurant->getTranslation('description', $locale),
            'opening_hours' => $restaurant->getTranslation('opening_hours', $locale),
            'cuisine' => $restaurant->cuisine,
            'address' => $restaurant->address,
            'city' => $restaurant->city,
            'phone' => $restaurant->phone,
            'logo_url' => $restaurant->logoUrl(),
            'cover_url' => $restaurant->coverUrl(),
            'currency' => $restaurant->currency,
            'show_prices' => $restaurant->show_prices,
            'default_locale' => $restaurant->default_locale,
        ];
    }

    /**
     * One dish for customers. Expects `nutrients` to be loaded.
     *
     * @return array<string, mixed>
     */
    public function item(MenuItem $item, string $locale, bool $showPrice = true): array
    {
        return [
            'id' => $item->id,
            'category_id' => $item->menu_category_id,
            'name' => $item->getTranslation('name', $locale),
            'description' => $item->getTranslation('description', $locale) ?: null,
            'contents' => $item->getTranslation('contents', $locale) ?: null,
            'serving_label' => $item->getTranslation('serving_label', $locale) ?: null,
            'image_url' => $item->imageUrl(),
            'price' => $showPrice ? $item->price : null,
            'is_featured' => $item->is_featured,
            'allergens' => array_values($item->allergens ?? []),
            'allergen_free' => $item->allergen_free_confirmed && empty($item->allergens),
            'tags' => array_values($item->dietary_tags ?? []),
            'nutrition' => $this->nutrition($item),
            'source' => [
                'type' => $item->nutrition_source,
                'reference' => $item->nutrition_reference,
                'updated_at' => ($item->nutrition_updated_at ?? $item->updated_at)?->toIso8601String(),
            ],
        ];
    }

    /**
     * Declared values per serving, plus kJ and salt derived as the regulations require.
     *
     * @return array<string, mixed>
     */
    public function nutrition(MenuItem $item): array
    {
        return [
            'serving_g' => $item->serving_size_g,
            'energy_kcal' => $item->energy_kcal,
            'energy_kj' => (int) round($item->energy_kcal * 4.184),
            'fat_g' => $item->fat_g,
            'saturates_g' => $item->saturates_g,
            'carbs_g' => $item->carbs_g,
            'sugars_g' => $item->sugars_g,
            'fiber_g' => $item->fiber_g,
            'protein_g' => $item->protein_g,
            'salt_g' => round($item->saltG(), 3),
            'sodium_mg' => $item->sodium_mg,
            'extra' => $item->nutrients
                ->mapWithKeys(fn (Nutrient $n) => [$n->code => (float) $n->pivot->amount_per_serving])
                ->all(),
        ];
    }

    /**
     * Two-level category tree; each node lists the ids of its dishes. Categories without
     * dishes (directly or in a sub-category) are left out.
     *
     * @param  Collection<int, MenuCategory>  $categories  active categories, ordered
     * @param  Collection<int, MenuItem>  $items
     * @return array<int, array<string, mixed>>
     */
    public function tree(Collection $categories, Collection $items, string $locale): array
    {
        $itemIds = $items->groupBy('menu_category_id')->map(fn ($group) => $group->pluck('id')->values()->all());
        $node = fn (MenuCategory $c) => [
            'id' => $c->id,
            'name' => $c->getTranslation('name', $locale),
            'description' => $c->getTranslation('description', $locale) ?: null,
            'items' => $itemIds[$c->id] ?? [],
        ];

        return $categories->whereNull('parent_id')
            ->map(function (MenuCategory $main) use ($categories, $node) {
                $children = $categories->where('parent_id', $main->id)
                    ->map($node)
                    ->filter(fn (array $child) => $child['items'])
                    ->values()
                    ->all();

                return $node($main) + ['children' => $children];
            })
            ->filter(fn (array $main) => $main['items'] || $main['children'])
            ->values()
            ->all();
    }
}
