<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Nutrient;
use App\Models\Restaurant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * The only writer of dish data: translations, the mandatory declaration (columns) and the
 * optional nutrients (menu_item_nutrients) are saved together so they cannot drift apart.
 */
class MenuItemService
{
    private const NUTRITION_FIELDS = ['serving_size_g', 'energy_kcal', 'fat_g', 'saturates_g', 'carbs_g', 'sugars_g', 'fiber_g', 'protein_g', 'sodium_mg'];

    /**
     * @param  array<string, mixed>  $data  validated SaveMenuItemRequest data
     */
    public function save(Restaurant $restaurant, array $data, ?UploadedFile $image = null, ?MenuItem $item = null): MenuItem
    {
        $item ??= new MenuItem(['restaurant_id' => $restaurant->id]);
        $isNew = ! $item->exists;

        $attributes = [
            'menu_category_id' => $data['menu_category_id'],
            'name' => self::translations($data['name'] ?? []),
            'description' => self::translations($data['description'] ?? []),
            'contents' => self::translations($data['contents'] ?? []),
            'serving_label' => self::translations($data['serving_label'] ?? []),
            'price' => $data['price'] ?? null,
            'serving_size_g' => $data['serving_size_g'],
            'energy_kcal' => $data['energy_kcal'],
            'fat_g' => $data['fat_g'],
            'saturates_g' => $data['saturates_g'],
            'carbs_g' => $data['carbs_g'],
            'sugars_g' => $data['sugars_g'],
            'fiber_g' => $data['fiber_g'] ?? null,
            'protein_g' => $data['protein_g'],
            // The form asks for salt (as labelled in the EU and Turkey); sodium is stored (Codex, meal logs).
            'sodium_mg' => round((float) $data['salt_g'] * 1000 / config('menu.salt_per_sodium'), 1),
            'allergens' => array_values($data['allergens'] ?? []),
            'allergen_free_confirmed' => empty($data['allergens']) && ($data['allergen_free_confirmed'] ?? false),
            'dietary_tags' => array_values($data['dietary_tags'] ?? []),
            'nutrition_source' => $data['nutrition_source'],
            'nutrition_reference' => $data['nutrition_reference'] ?? null,
            'is_available' => $data['is_available'] ?? true,
            'is_featured' => $data['is_featured'] ?? false,
        ];

        $extra = $this->optionalNutrients($data['nutrients'] ?? []);

        return DB::transaction(function () use ($restaurant, $item, $isNew, $attributes, $extra, $image, $data) {
            $item->fill($attributes);

            $nutritionChanged = $isNew || $item->isDirty(self::NUTRITION_FIELDS) || $this->extrasChanged($item, $extra);
            if ($nutritionChanged) {
                $item->nutrition_updated_at = now();
            }
            if ($isNew || $item->isDirty('menu_category_id')) {
                $item->sort_order = (int) $restaurant->items()->where('menu_category_id', $item->menu_category_id)->max('sort_order') + 1;
            }

            if ($image || ($data['remove_image'] ?? false)) {
                if ($item->image_path) {
                    Storage::disk('public')->delete($item->image_path);
                }
                $item->image_path = $image?->store("restaurants/{$restaurant->id}/items", 'public');
            }

            $item->save();
            $item->nutrients()->sync(collect($extra)->map(fn ($amount) => ['amount_per_serving' => $amount])->all());

            return $item;
        });
    }

    public function delete(MenuItem $item): void
    {
        // Soft delete: meal logs keep their snapshot, and the image stays for the record.
        $item->delete();
    }

    /**
     * Every locale is written (spatie merges translations, so a cleared field must be set
     * explicitly). Empty strings are ignored on read, so a blank English text falls back to Turkish.
     *
     * @param  array<string, string|null>  $values
     * @return array<string, string>
     */
    public static function translations(array $values): array
    {
        return collect(config('menu.locales'))
            ->mapWithKeys(fn (string $locale) => [$locale => trim((string) ($values[$locale] ?? ''))])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $values  INFOODS code => amount
     * @return array<int, float> nutrient id => amount
     */
    private function optionalNutrients(array $values): array
    {
        $ids = Nutrient::catalogue()->filter->isOptional()->pluck('id', 'code');

        return collect($values)
            ->filter(fn ($amount, $code) => $amount !== null && $amount !== '' && isset($ids[$code]))
            ->mapWithKeys(fn ($amount, $code) => [$ids[$code] => round((float) $amount, 3)])
            ->all();
    }

    /** @param  array<int, float>  $extra */
    private function extrasChanged(MenuItem $item, array $extra): bool
    {
        if (! $item->exists) {
            return true;
        }
        $current = $item->nutrients()->get()->mapWithKeys(fn ($n) => [$n->id => round((float) $n->pivot->amount_per_serving, 3)])->all();
        ksort($current);
        ksort($extra);

        return $current != $extra;
    }
}
